#!/usr/bin/env node
/**
 * 把 Typecho（Cuckoo 主题）站点导出为纯静态文件，用于 GitHub Pages。
 *
 * 原理：
 *   1. 启动本地 PHP 内置服务器（与平时 `http://127.0.0.1:8080` 运行的是同一套源码与数据库）；
 *   2. 从首页开始按真实链接抓取所有页面（首页/分页/文章/页面/分类/标签/日期归档/订阅源）；
 *   3. 把页面里的站点地址替换为 GitHub Pages 公开地址，其余 HTML、样式、JS 一字不改；
 *   4. 主题目录（含全部背景图、随机封面图、字体）与上传目录原样复制。
 *
 * 因此部署后的主题、配色、背景与本地原博客完全一致。
 *
 * 用法：
 *   node tools/export-static.mjs --out=dist --public-url=https://8sdghg4nzm-rgb.github.io/shiguang
 * 可选参数：
 *   --php=php             PHP 可执行文件（默认取环境变量 PHP_BIN 或 PATH 中的 php）
 *   --port=8099           导出时临时 PHP 服务器端口
 *   --site=site           Typecho 站点目录（相对仓库根目录）
 *   --src-url=http://127.0.0.1:8080  页面里原本的站点地址（即数据库 siteUrl）
 */
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

function opt(name, def) {
  const hit = process.argv.slice(2).find((a) => a === `--${name}` || a.startsWith(`--${name}=`));
  if (!hit) return def;
  return hit.includes('=') ? hit.slice(hit.indexOf('=') + 1) : true;
}

const OUT = path.resolve(ROOT, String(opt('out', 'dist')));
const SITE = path.resolve(ROOT, String(opt('site', 'site')));
const PUBLIC_URL = String(opt('public-url', 'https://8sdghg4nzm-rgb.github.io/shiguang')).replace(/\/+$/, '');
const SRC_URL = String(opt('src-url', 'http://127.0.0.1:8080')).replace(/\/+$/, '');
const PHP = String(opt('php', process.env.PHP_BIN || 'php'));
const PORT = Number(opt('port', '8099'));
const LOCAL = `http://127.0.0.1:${PORT}`;

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

// 用 node:http 抓取（PHP 内置服务器以 Connection: close 结束响应，Node 的 fetch/undici 会因此报错）
function httpGet(pathname) {
  return new Promise((resolve, reject) => {
    const req = http.request(
      {
        host: '127.0.0.1',
        port: PORT,
        path: encodeURI(pathname),
        method: 'GET',
        headers: { 'User-Agent': 'shiguang-static-export', Connection: 'close' },
      },
      (res) => {
        const chunks = [];
        res.on('data', (c) => chunks.push(c));
        res.on('end', () => resolve({ status: res.statusCode || 0, headers: res.headers, body: Buffer.concat(chunks) }));
        res.on('error', reject);
      }
    );
    req.on('error', reject);
    req.setTimeout(30000, () => req.destroy(new Error('请求超时: ' + pathname)));
    req.end();
  });
}

const warned = new Set();
const warn = (msg) => {
  if (!warned.has(msg)) {
    warned.add(msg);
    console.warn('[warn] ' + msg);
  }
};

/* ---------------- 路径映射 ---------------- */

function urlToFile(urlPath) {
  let p = decodeURIComponent(urlPath.split('?')[0]);
  if (p.endsWith('/')) p += 'index.html';
  const file = path.join(OUT, p.replace(/^\/+/, ''));
  if (file !== OUT && !file.startsWith(OUT + path.sep)) throw new Error('非法的 URL 路径: ' + urlPath);
  return file;
}

const ASSET_RE = /\.(css|js|mjs|map|json|png|jpe?g|gif|webp|svg|ico|bmp|woff2?|ttf|eot|otf|mp3|mp4|webm|ogg|zip|rar|7z|pdf)$/i;
const SKIP_RE = /^\/(usr|var|admin|action|install|index\.php)(\/|$|\.)/;

function isAssetOrAction(p) {
  return ASSET_RE.test(p) || SKIP_RE.test(p);
}

/* ---------------- 页面解析 ---------------- */

function extractLinks(html) {
  const out = new Set();
  const re = /(?:href|src|action)\s*=\s*["']([^"']+)["']/gi;
  let m;
  while ((m = re.exec(html))) {
    const raw = m[1].trim().replace(/&amp;/g, '&');
    if (!raw || raw.startsWith('#') || /^(javascript|mailto|tel|data):/i.test(raw)) continue;
    let p = null;
    if (raw.startsWith(PUBLIC_URL)) p = raw.slice(PUBLIC_URL.length) || '/';
    else if (raw.startsWith(SRC_URL)) p = raw.slice(SRC_URL.length) || '/';
    else if (raw.startsWith('/') && !raw.startsWith('//')) {
      warn('发现站内根相对链接（需留意子路径部署）: ' + raw.slice(0, 80));
      continue;
    } else continue;
    p = p.split('#')[0];
    if (p.includes('?')) {
      warn('跳过带查询参数的内链: ' + raw.slice(0, 80));
      continue;
    }
    if (!p.startsWith('/')) continue;
    if (isAssetOrAction(p)) continue;
    out.add(p);
  }
  return [...out];
}

const decodeEntities = (s) =>
  s
    .replace(/&nbsp;/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#0?39;/g, "'")
    .replace(/&#x([0-9a-f]+);/gi, (_, h) => String.fromCodePoint(parseInt(h, 16)))
    .replace(/&#(\d+);/g, (_, d) => String.fromCodePoint(Number(d)));

function stripTags(html) {
  return decodeEntities(
    html
      .replace(/<script[\s\S]*?<\/script>/gi, ' ')
      .replace(/<style[\s\S]*?<\/style>/gi, ' ')
      .replace(/<[^>]+>/g, ' ')
  )
    .replace(/\s+/g, ' ')
    .trim();
}

function buildIndexEntry(html, urlPath) {
  const titleM = html.match(/<title>([\s\S]*?)<\/title>/i);
  let title = titleM ? decodeEntities(titleM[1]).trim() : urlPath;
  const parts = title.split(' - ');
  if (parts.length > 1) title = parts.slice(0, -1).join(' - ');

  const dateM = html.match(/property="article:published_time"\s+content="([^"]+)"/i);
  let date = dateM ? dateM[1].slice(0, 10) : '';
  if (!date) {
    const dm = html.match(/<time[^>]*datetime="(\d{4}-\d{2}-\d{2})/i);
    if (dm) date = dm[1];
  }

  const tags = [];
  const tagRe = new RegExp(`href="${PUBLIC_URL.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}/tag/[^"]+"[^>]*>([^<]+)<`, 'g');
  let tm;
  while ((tm = tagRe.exec(html))) {
    const t = decodeEntities(tm[1]).replace(/^#/, '').trim();
    if (t && !tags.includes(t)) tags.push(t);
  }

  // 只截取正文区域（post-content 到 emoji 弹窗之前），避免把导航/侧边栏/标签云等公共文字混进搜索索引
  const ci = html.search(/<div class="post-content[^"]*"/);
  let scope = html;
  if (ci >= 0) {
    const endMark = html.indexOf('emoji-dialog', ci);
    scope = endMark > ci ? html.slice(ci, endMark) : html.slice(ci, ci + 80000);
  }
  const body = stripTags(scope);
  return { title, url: urlPath, date, tags, text: body.slice(0, 6000) };
}

/* ---------------- 增强脚本（仅增强交互，不改主题外观） ---------------- */

function enhanceJs() {
  return `(function () {
  var BASE = ${JSON.stringify(PUBLIC_URL)};
  // 1) 搜索：静态站没有服务端搜索，改为跳转到站内静态搜索页
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.id === 'search') {
      e.preventDefault();
      e.stopImmediatePropagation();
      var inp = f.querySelector('input[name="s"]');
      var q = (inp && inp.value || '').trim();
      if (q) location.href = BASE + '/search.html?q=' + encodeURIComponent(q);
    }
  }, true);
  // 2) 评论：原提交地址是 PHP 接口，静态托管下给出友好提示
  function patchComments() {
    if (window.Comments && !window.Comments.__sgPatched) {
      window.Comments.__sgPatched = true;
      window.Comments.submit = function () {
        var msg = '本站为纯静态托管，暂不支持在线评论。欢迎到 GitHub 仓库留言～';
        if (window.mdui && window.mdui.snackbar) window.mdui.snackbar({ message: msg, position: 'right-bottom' });
        else alert(msg);
        return false;
      };
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', patchComments);
  else patchComments();
  window.addEventListener('load', patchComments);
})();
`;
}

function injectEnhance(html) {
  const tag = `<script src="${PUBLIC_URL}/static-enhance.js" defer></script>`;
  if (/<\/body>/i.test(html)) return html.replace(/<\/body>/i, `${tag}\n</body>`);
  return html + '\n' + tag;
}

const SHELL_CSS = `*{box-sizing:border-box}
html,body{margin:0;min-height:100%}
body{font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Hiragino Sans GB","Microsoft YaHei","Noto Sans SC",sans-serif;color:#f4eef2;background:#14101b center/cover fixed no-repeat;background-image:linear-gradient(rgba(18,10,26,.62),rgba(18,10,26,.78)),url("${PUBLIC_URL}/usr/themes/Cuckoo/assets/images/bg.jpg")}
a{color:inherit;text-decoration:none}
.topbar{display:flex;align-items:center;gap:12px;padding:14px 20px;background:rgba(20,12,28,.72);backdrop-filter:blur(10px);border-bottom:1px solid rgba(255,255,255,.08);position:sticky;top:0;z-index:5}
.topbar .brand{font-size:18px;font-weight:700;letter-spacing:.06em}
.topbar .brand:hover{color:#ff88a6}
.topbar .sub{opacity:.6;font-size:13px}
.wrap{max-width:760px;margin:0 auto;padding:36px 18px 60px}
.searchbar{display:flex;gap:10px;margin-bottom:22px}
.searchbar input{flex:1;min-width:0;padding:13px 16px;border-radius:10px;border:1px solid rgba(255,255,255,.18);background:rgba(28,18,36,.72);color:#fff;font-size:15px;outline:none;transition:border-color .2s,box-shadow .2s}
.searchbar input:focus{border-color:#ff6f95;box-shadow:0 0 0 3px rgba(255,111,149,.22)}
.searchbar button{padding:0 22px;border:0;border-radius:10px;background:#ff4f81;color:#fff;font-size:15px;font-weight:600;cursor:pointer;transition:background .2s}
.searchbar button:hover{background:#ff6f95}
.stats{font-size:13px;opacity:.72;margin:0 0 14px;min-height:18px}
.card{display:block;padding:18px 20px;margin-bottom:14px;border-radius:12px;background:rgba(28,18,36,.74);border:1px solid rgba(255,255,255,.09);backdrop-filter:blur(8px);transition:transform .18s,border-color .18s}
.card:hover{transform:translateY(-2px);border-color:rgba(255,111,149,.55)}
.card h3{margin:0 0 8px;font-size:17px;line-height:1.5;color:#ffd7e2}
.card p{margin:0 0 10px;font-size:14px;line-height:1.75;color:rgba(244,238,242,.86)}
.card .meta{font-size:12px;opacity:.6}
.empty{padding:40px 10px;text-align:center;opacity:.75;font-size:14px}
.back{display:inline-block;margin-top:8px;color:#ff88a6;font-size:14px}
.back:hover{text-decoration:underline}`;

function searchHtml() {
  return `<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>搜索 - 拾光笔记</title>
<link rel="shortcut icon" href="${PUBLIC_URL}/usr/themes/Cuckoo/assets/images/favicon.ico">
<style>${SHELL_CSS}</style>
</head>
<body>
<div class="topbar"><a class="brand" href="${PUBLIC_URL}/">拾光笔记</a><span class="sub">搜索</span></div>
<div class="wrap">
  <div class="searchbar">
    <input id="q" type="search" placeholder="输入关键词搜索文章…" autocomplete="off">
    <button id="btn" type="button">搜索</button>
  </div>
  <p class="stats" id="stats"></p>
  <div id="results"></div>
</div>
<script>
(function () {
  var BASE = ${JSON.stringify(PUBLIC_URL)};
  var input = document.getElementById('q');
  var results = document.getElementById('results');
  var stats = document.getElementById('stats');
  var INDEX = null;
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function load() {
    if (!INDEX) INDEX = fetch(BASE + '/search-index.json').then(function (r) { return r.json(); });
    return INDEX;
  }
  function run(q) {
    q = String(q || '').trim();
    if (!q) { stats.textContent = ''; results.innerHTML = '<div class="empty">输入关键词，搜索站内文章</div>'; return; }
    load().then(function (idx) {
      var words = q.toLowerCase().split(/\\s+/).filter(Boolean);
      var hits = [];
      idx.forEach(function (p) {
        var hay = (p.title + ' ' + (p.tags || []).join(' ') + ' ' + p.text).toLowerCase();
        if (!words.every(function (w) { return hay.indexOf(w) >= 0; })) return;
        var text = p.text || '';
        var pos = text.toLowerCase().indexOf(words[0]);
        var start = Math.max(0, pos - 40);
        var snippet = (start > 0 ? '…' : '') + text.slice(start, start + 110) + '…';
        hits.push({ p: p, snippet: snippet });
      });
      stats.textContent = hits.length ? '共找到 ' + hits.length + ' 篇文章' : '';
      results.innerHTML = hits.length
        ? hits.map(function (h) {
            return '<a class="card" href="' + BASE + h.p.url + '"><h3>' + esc(h.p.title) + '</h3><p>' + esc(h.snippet) +
              '</p><div class="meta">' + esc(h.p.date || '') + (h.p.tags && h.p.tags.length ? ' · ' + esc(h.p.tags.join(' / ')) : '') + '</div></a>';
          }).join('')
        : '<div class="empty">没有找到相关文章，换个关键词试试～</div>';
    }).catch(function () {
      results.innerHTML = '<div class="empty">搜索数据加载失败，请稍后再试</div>';
    });
  }
  var q0 = new URLSearchParams(location.search).get('q') || '';
  input.value = q0;
  run(q0);
  document.getElementById('btn').addEventListener('click', function () { run(input.value); });
  input.addEventListener('keydown', function (e) { if (e.key === 'Enter') run(input.value); });
})();
</script>
</body>
</html>
`;
}

function notFoundHtml() {
  return `<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>页面走丢了 - 拾光笔记</title>
<link rel="shortcut icon" href="${PUBLIC_URL}/usr/themes/Cuckoo/assets/images/favicon.ico">
<style>${SHELL_CSS}</style>
</head>
<body>
<div class="topbar"><a class="brand" href="${PUBLIC_URL}/">拾光笔记</a><span class="sub">404</span></div>
<div class="wrap"><div class="empty">这个页面走丢了，就像散落在时光里的句子。<div><a class="back" href="${PUBLIC_URL}/">← 回到首页</a></div></div></div>
</body>
</html>
`;
}

/* ---------------- 主流程 ---------------- */

async function waitForServer() {
  for (let i = 0; i < 80; i++) {
    try {
      const r = await httpGet('/');
      if (r.status === 200) return;
    } catch {}
    await sleep(500);
  }
  throw new Error(`PHP 内置服务器未能在 ${LOCAL} 启动（php=${PHP}）`);
}

async function main() {
  if (!fs.existsSync(path.join(SITE, 'index.php'))) throw new Error('未找到站点目录: ' + SITE);
  fs.rmSync(OUT, { recursive: true, force: true });
  fs.mkdirSync(OUT, { recursive: true });

  console.log(`[export] site=${SITE}`);
  console.log(`[export] ${SRC_URL} -> ${PUBLIC_URL}`);

  const php = spawn(PHP, ['-S', `127.0.0.1:${PORT}`, '-t', SITE, path.join(SITE, 'router.php')], {
    cwd: ROOT,
    stdio: 'ignore',
  });
  php.on('error', (e) => console.error('[php] ' + e.message));

  try {
    await waitForServer();

    const seen = new Set();
    const queue = ['/'];
    const saved = [];
    const index = [];

    while (queue.length) {
      const u = queue.shift();
      if (seen.has(u)) continue;
      seen.add(u);

      let res;
      try {
        res = await httpGet(u);
      } catch (e) {
        console.warn(`[skip] ${u} 抓取失败: ${e.message}`);
        continue;
      }
      if (res.status >= 300 && res.status < 400) {
        const loc = res.headers.location || '';
        warn(`跳转未跟随: ${u} -> ${loc}`);
        continue;
      }
      if (res.status !== 200) {
        console.warn(`[skip] ${u} -> HTTP ${res.status}`);
        continue;
      }

      const ct = String(res.headers['content-type'] || '').toLowerCase();
      const buf = res.body;
      const isHtml = ct.includes('text/html') || u.endsWith('.html');
      const isText = isHtml || ct.startsWith('text/') || ct.includes('xml') || ct.includes('json') || ct.includes('javascript');

      const file = urlToFile(u);
      fs.mkdirSync(path.dirname(file), { recursive: true });

      if (isText) {
        // Typecho 会按请求 Host 生成链接，所以本机临时端口和数据库里的站点地址都要替换成公开地址
        let text = buf.toString('utf8').split(LOCAL).join(PUBLIC_URL).split(SRC_URL).join(PUBLIC_URL);
        if (isHtml) {
          if (/^\/archives\/\d+\/$/.test(u)) index.push(buildIndexEntry(text, u));
          text = injectEnhance(text);
          for (const link of extractLinks(text)) if (!seen.has(link) && !queue.includes(link)) queue.push(link);
        }
        fs.writeFileSync(file, text, 'utf8');
      } else {
        fs.writeFileSync(file, buf);
      }
      saved.push(u);
    }

    /* 复制静态资源（主题里的全部背景/随机封面/字体/脚本 + 上传目录） */
    const copyDirs = ['usr/themes/Cuckoo', 'usr/uploads', 'usr/plugins'];
    for (const rel of copyDirs) {
      const from = path.join(SITE, rel);
      if (fs.existsSync(from)) {
        fs.cpSync(from, path.join(OUT, rel), { recursive: true });
        console.log(`[copy] ${rel}`);
      }
    }

    /* 搜索索引、增强脚本、静态搜索页、404、.nojekyll */
    index.sort((a, b) => (a.date < b.date ? 1 : -1));
    fs.writeFileSync(path.join(OUT, 'search-index.json'), JSON.stringify(index), 'utf8');
    fs.writeFileSync(path.join(OUT, 'static-enhance.js'), enhanceJs(), 'utf8');
    fs.writeFileSync(path.join(OUT, 'search.html'), searchHtml(), 'utf8');
    fs.writeFileSync(path.join(OUT, '404.html'), notFoundHtml(), 'utf8');
    fs.writeFileSync(path.join(OUT, '.nojekyll'), '', 'utf8');

    console.log(`[done] 页面 ${saved.length} 个，搜索索引文章 ${index.length} 篇`);
    console.log('[done] ' + saved.sort().join(' '));
  } finally {
    try {
      php.kill();
    } catch {}
  }
}

main().catch((e) => {
  console.error('[export] 失败: ' + e.message);
  process.exit(1);
});
