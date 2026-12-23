<?php
/**
 * 把 Typecho 数据库里的内容导出为仓库内的 content/ 内容层（Markdown + meta.json）。
 * 这是「本地 Typecho 后台 → 在线后台」的单向迁移/备份工具；日常发布以 content/ 为准。
 *
 * 用法：
 *   php tools/export-content.php [--db=site/usr/blog.db] [--out=content]
 *
 * 输出：
 *   content/posts/<slug>.md   文章（含草稿）
 *   content/pages/<slug>.md   独立页面
 *   content/meta.json         站点设置、分类、标签、背景音乐列表
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$opts = ['db' => 'site/usr/blog.db', 'out' => 'content'];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z]+)=(.*)$/', $arg, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$dbPath = $opts['db'];
$outDir = rtrim($opts['out'], '/');
if (!is_file($dbPath)) {
    fwrite(STDERR, "[export-content] 数据库不存在: {$dbPath}\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/* ---------------- 读取数据 ---------------- */

$options = [];
foreach ($pdo->query("SELECT name, value FROM typecho_options WHERE name IN ('title','description','keywords')") as $r) {
    $options[$r['name']] = (string)$r['value'];
}
$theme = [];
$tv = $pdo->query("SELECT value FROM typecho_options WHERE name = 'theme:Cuckoo'")->fetchColumn();
if ($tv) {
    $decoded = json_decode($tv, true);
    if (is_array($decoded)) $theme = $decoded;
}

$metas = [];
foreach ($pdo->query("SELECT mid, name, slug, type, description, \"order\" AS ord FROM typecho_metas ORDER BY \"order\" ASC, mid ASC") as $r) {
    $metas[(int)$r['mid']] = $r;
}

/* 分类 / 标签 */
$categories = [];
$tags = [];
foreach ($metas as $m) {
    if ($m['type'] === 'category') {
        $categories[] = [
            'name' => $m['name'],
            'slug' => $m['slug'],
            'description' => $m['description'] !== null ? (string)$m['description'] : '',
            'order' => (int)$m['ord'],
        ];
    } elseif ($m['type'] === 'tag') {
        $tags[] = ['name' => $m['name'], 'slug' => $m['slug']];
    }
}

/* 自定义字段 */
$fields = [];
foreach ($pdo->query("SELECT cid, name, str_value, int_value FROM typecho_fields") as $r) {
    $fields[(int)$r['cid']][$r['name']] = $r['str_value'] !== null && $r['str_value'] !== '' ? (string)$r['str_value'] : $r['int_value'];
}

/* 关联 */
$rels = [];
foreach ($pdo->query("SELECT cid, mid FROM typecho_relationships ORDER BY cid, mid") as $r) {
    $rels[(int)$r['cid']][] = (int)$r['mid'];
}

/* 时区 */
$tz = new DateTimeZone('+08:00');
$iso = function ($ts) use ($tz) {
    if (!$ts) return '';
    return (new DateTimeImmutable('@' . (int)$ts))->setTimezone($tz)->format('c');
};

/* 现有 meta.json（保留后台里配置过的音乐列表等） */
$metaPath = $outDir . '/meta.json';
$oldMeta = [];
if (is_file($metaPath)) {
    $decoded = json_decode((string)file_get_contents($metaPath), true);
    if (is_array($decoded)) $oldMeta = $decoded;
}

$site = [
    'title' => (string)($theme['webTitle'] ?? '') !== '' ? (string)$theme['webTitle'] : ($options['title'] ?? ''),
    'nickname' => (string)($theme['title'] ?? ''),
    'describe' => (string)($theme['describe'] ?? ''),
    'seoDescription' => $options['description'] ?? '',
    'keywords' => $options['keywords'] ?? '',
    'copy' => (string)($theme['copy'] ?? ''),
    'primaryColor' => (string)($theme['primaryColor'] ?? 'pink'),
    'accentColor' => (string)($theme['accentColor'] ?? 'pink'),
];
$music = isset($oldMeta['music']) && is_array($oldMeta['music']) ? array_values($oldMeta['music']) : [];

$meta = [
    'site' => $site,
    'categories' => $categories,
    'tags' => $tags,
    'music' => $music,
];

/* ---------------- 写文件 ---------------- */

function write_lf($path, $content)
{
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    file_put_contents($path, str_replace("\r\n", "\n", $content));
}

function jstr($v)
{
    return json_encode((string)$v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function safe_filename($slug, $cid)
{
    $s = trim((string)$slug);
    $s = preg_replace('/[^\p{L}\p{N}._-]+/u', '-', $s);
    $s = trim($s, '-.');
    return $s !== '' ? $s : ('item-' . $cid);
}

function build_markdown($fm, $body)
{
    $order = ['title', 'slug', 'cid', 'date', 'updated', 'status', 'category', 'tags', 'cover', 'excerpt', 'template', 'order', 'allowComment', 'articleType'];
    $out = "---\n";
    foreach ($order as $k) {
        if (!array_key_exists($k, $fm) || $fm[$k] === null) continue;
        $out .= $k . ': ' . json_encode($fm[$k], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }
    $out .= "---\n\n";
    $out .= rtrim(str_replace("\r\n", "\n", (string)$body)) . "\n";
    return $out;
}

$catMidToName = [];
foreach ($metas as $mid => $m) {
    if ($m['type'] === 'category') $catMidToName[$mid] = $m['name'];
}

$postsDir = $outDir . '/posts';
$pagesDir = $outDir . '/pages';
foreach ([$postsDir, $pagesDir] as $d) {
    if (is_dir($d)) {
        foreach (glob($d . '/*.md') as $f) @unlink($f);
    }
}

$rows = $pdo->query("SELECT * FROM typecho_contents WHERE type IN ('post','page') ORDER BY cid ASC");
$countPost = 0;
$countPage = 0;
foreach ($rows as $r) {
    $cid = (int)$r['cid'];
    $f = $fields[$cid] ?? [];
    $text = (string)$r['text'];
    // Typecho 用 <!--markdown--> 标记正文以 Markdown 渲染
    $body = preg_replace('/^\s*<!--markdown-->\s*/u', '', $text);

    $cats = [];
    $tagNames = [];
    foreach ($rels[$cid] ?? [] as $mid) {
        if (!isset($metas[$mid])) continue;
        if ($metas[$mid]['type'] === 'category') $cats[] = $metas[$mid]['name'];
        if ($metas[$mid]['type'] === 'tag') $tagNames[] = $metas[$mid]['name'];
    }

    $fm = [
        'title' => (string)$r['title'],
        'slug' => (string)$r['slug'],
        'cid' => $cid,
        'date' => $iso($r['created']),
        'updated' => $iso($r['modified'] ?: $r['created']),
        'status' => (string)$r['status'],
    ];
    if ($r['type'] === 'post') {
        $fm['category'] = $cats[0] ?? '';
        $fm['tags'] = array_values($tagNames);
        $fm['cover'] = (string)($f['wzimg'] ?? '');
        // Cuckoo 主题的「无封面/日常/文章」类型
        $fm['articleType'] = (string)($f['articleType'] ?? 'article') ?: 'article';
        $fm['allowComment'] = ($r['allowComment'] === '1');
        $file = $postsDir . '/' . safe_filename($r['slug'], $cid) . '.md';
        write_lf($file, build_markdown($fm, $body));
        $countPost++;
    } else {
        $fm['template'] = (string)$r['template'];
        $fm['order'] = (int)$r['order'];
        $fm['status'] = (string)$r['status'];
        if (($f['wzimg'] ?? '') !== '') $fm['cover'] = (string)$f['wzimg'];
        $file = $pagesDir . '/' . safe_filename($r['slug'], $cid) . '.md';
        write_lf($file, build_markdown($fm, $body));
        $countPage++;
    }
}

write_lf($metaPath, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");

echo "[export-content] 文章 {$countPost} 篇，页面 {$countPage} 个，分类 " . count($categories) . " 个，标签 " . count($tags) . " 个，音乐 " . count($music) . " 首 -> {$outDir}\n";
