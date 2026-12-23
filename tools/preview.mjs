#!/usr/bin/env node
// 本地预览 dist/：模拟 GitHub Pages 项目页的子路径（如 http://127.0.0.1:8123/shiguang/）
// 用法：node tools/preview.mjs [--dir=dist] [--prefix=/shiguang] [--port=8123]
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
function opt(name, def) {
  const hit = process.argv.slice(2).find((a) => a === `--${name}` || a.startsWith(`--${name}=`));
  if (!hit) return def;
  return hit.includes('=') ? hit.slice(hit.indexOf('=') + 1) : true;
}
const DIR = path.resolve(ROOT, String(opt('dir', 'dist')));
const PREFIX = String(opt('prefix', '/shiguang')).replace(/\/+$/, '');
const PORT = Number(opt('port', '8123'));

const MIME = {
  '.html': 'text/html; charset=utf-8', '.css': 'text/css; charset=utf-8', '.js': 'text/javascript; charset=utf-8',
  '.mjs': 'text/javascript; charset=utf-8', '.json': 'application/json; charset=utf-8', '.xml': 'application/xml; charset=utf-8',
  '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.gif': 'image/gif',
  '.webp': 'image/webp', '.ico': 'image/x-icon', '.woff': 'font/woff', '.woff2': 'font/woff2', '.ttf': 'font/ttf',
  '.eot': 'application/vnd.ms-fontobject', '.otf': 'font/otf', '.txt': 'text/plain; charset=utf-8', '.map': 'application/json',
  '.mp4': 'video/mp4', '.webm': 'video/webm', '.mp3': 'audio/mpeg',
  '.m4a': 'audio/mp4', '.aac': 'audio/aac', '.ogg': 'audio/ogg', '.wav': 'audio/wav', '.flac': 'audio/flac',
};

http.createServer((req, res) => {
  let u = decodeURIComponent((req.url || '/').split('?')[0]);
  if (u === PREFIX) { res.writeHead(301, { Location: PREFIX + '/' }); return res.end(); }
  if (!u.startsWith(PREFIX + '/')) { res.writeHead(404, { 'Content-Type': 'text/plain' }); return res.end('Not under ' + PREFIX); }
  let rel = u.slice(PREFIX.length);
  if (rel.endsWith('/')) rel += 'index.html';
  const file = path.join(DIR, rel.replace(/^\/+/, ''));
  if (!file.startsWith(DIR + path.sep) || !fs.existsSync(file) || fs.statSync(file).isDirectory()) {
    const nf = path.join(DIR, '404.html');
    res.writeHead(404, { 'Content-Type': 'text/html; charset=utf-8' });
    return res.end(fs.existsSync(nf) ? fs.readFileSync(nf) : '404');
  }
  const stat = fs.statSync(file);
  const type = MIME[path.extname(file).toLowerCase()] || 'application/octet-stream';
  const size = stat.size;
  const baseHead = { 'Content-Type': type, 'Accept-Ranges': 'bytes', 'Cache-Control': 'no-cache' };
  // 支持 Range（音频/视频拖动与时长探测需要 206 + Content-Length）
  let start = 0, end = size - 1, status = 200;
  const range = /^bytes=(\d*)-(\d*)$/.exec(String(req.headers.range || '').trim());
  if (range && (range[1] !== '' || range[2] !== '')) {
    if (range[1] === '') { start = Math.max(0, size - Number(range[2])); }
    else { start = Number(range[1]); if (range[2] !== '') end = Math.min(size - 1, Number(range[2])); }
    if (start > end || start >= size) {
      res.writeHead(416, { ...baseHead, 'Content-Range': `bytes */${size}` });
      return res.end();
    }
    status = 206;
    baseHead['Content-Range'] = `bytes ${start}-${end}/${size}`;
  }
  if (status === 200 && size === 0) { res.writeHead(200, { ...baseHead, 'Content-Length': '0' }); return res.end(); }
  res.writeHead(status, { ...baseHead, 'Content-Length': String(end - start + 1) });
  if (req.method === 'HEAD') return res.end();
  fs.createReadStream(file, { start, end }).pipe(res);
}).listen(PORT, '127.0.0.1', () => console.log(`[preview] http://127.0.0.1:${PORT}${PREFIX}/ -> ${DIR}`));
