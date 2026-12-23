<?php
/**
 * 构建期把 content/ 内容层（Markdown + meta.json）导入 Typecho SQLite 数据库。
 *
 * 数据库里只保留运行所需的骨架：表结构、管理员、评论、主题设置等；
 * 文章、页面、分类、标签、文章自定义字段、关联关系每次都会按 content/ 重建。
 * 因此，线上以 content/ 为唯一内容源（在线后台直接编辑它），
 * 本地 8080 的旧数据库不会再覆盖线上内容。
 *
 * 用法：
 *   php tools/import-content.php [--site=site] [--content=content]
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$opts = ['site' => 'site', 'content' => 'content'];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z]+)=(.*)$/', $arg, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$siteDir = rtrim($opts['site'], '/');
$contentDir = rtrim($opts['content'], '/');
$dbPath = $siteDir . '/usr/blog.db';
$metaPath = $contentDir . '/meta.json';
if (!is_file($dbPath)) {
    fwrite(STDERR, "[import] 数据库不存在: {$dbPath}\n");
    exit(1);
}
if (!is_file($metaPath)) {
    fwrite(STDERR, "[import] 缺少 {$metaPath}\n");
    exit(1);
}

$warn = function ($msg) {
    fwrite(STDERR, "[import][warn] {$msg}\n");
};

/* ---------------- 解析工具 ---------------- */

function parse_markdown_file($raw)
{
    $raw = str_replace("\r\n", "\n", (string)$raw);
    if (strncmp($raw, "---\n", 4) !== 0) {
        return ['fm' => [], 'body' => trim($raw)];
    }
    $rest = substr($raw, 4);
    $pos = strpos($rest, "\n---");
    if ($pos === false) {
        return ['fm' => [], 'body' => trim($raw)];
    }
    $fmRaw = substr($rest, 0, $pos);
    $after = substr($rest, $pos + 4); // \n--- 之后
    if (isset($after[0]) && $after[0] === "\n") $after = substr($after, 1);
    $fm = [];
    foreach (explode("\n", $fmRaw) as $line) {
        if (trim($line) === '') continue;
        $i = strpos($line, ':');
        if ($i === false) continue;
        $key = trim(substr($line, 0, $i));
        $val = trim(substr($line, $i + 1));
        if ($key === '') continue;
        if ($val === '') {
            $fm[$key] = '';
            continue;
        }
        $decoded = json_decode($val, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $fm[$key] = $decoded;
        } else {
            $fm[$key] = trim($val, "\"'");
        }
    }
    return ['fm' => $fm, 'body' => trim($after)];
}

function slugify_ascii($s)
{
    $s = strtolower((string)$s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim($s, '-');
    return $s;
}

function unique_slug($slug, &$used, $fallback)
{
    $base = $slug !== '' ? $slug : $fallback;
    $candidate = $base;
    $n = 2;
    while (isset($used[$candidate])) {
        $candidate = $base . '-' . $n;
        $n++;
    }
    $used[$candidate] = true;
    return $candidate;
}

function parse_date_ts($str, $fallback = null)
{
    if ($str === '' || $str === null) return $fallback ?? time();
    $ts = strtotime((string)$str);
    return $ts === false ? ($fallback ?? time()) : $ts;
}

/* ---------------- 读取 content/ ---------------- */

$meta = json_decode((string)file_get_contents($metaPath), true);
if (!is_array($meta)) {
    fwrite(STDERR, "[import] meta.json 不是合法 JSON\n");
    exit(1);
}
$siteMeta = isset($meta['site']) && is_array($meta['site']) ? $meta['site'] : [];
$categoriesIn = isset($meta['categories']) && is_array($meta['categories']) ? array_values($meta['categories']) : [];
$tagsIn = isset($meta['tags']) && is_array($meta['tags']) ? array_values($meta['tags']) : [];
$music = isset($meta['music']) && is_array($meta['music']) ? array_values($meta['music']) : [];

$readDir = function ($dir) use ($warn) {
    $items = [];
    if (!is_dir($dir)) return $items;
    $files = glob($dir . '/*.md') ?: [];
    sort($files, SORT_STRING);
    foreach ($files as $file) {
        $parsed = parse_markdown_file(file_get_contents($file));
        $fm = $parsed['fm'];
        if (empty($fm['title'])) {
            $warn('跳过缺少标题的文件: ' . basename($file));
            continue;
        }
        $items[] = ['file' => basename($file), 'fm' => $fm, 'body' => $parsed['body']];
    }
    return $items;
};
$postsIn = $readDir($contentDir . '/posts');
$pagesIn = $readDir($contentDir . '/pages');

/* 为缺少 cid 的条目补上（放在已有最大 cid 之后），保证每个条目都有唯一 cid */
$allItems = array_merge($postsIn, $pagesIn);
$usedCid = [];
$maxCid = 0;
foreach ($allItems as $it) {
    $cid = isset($it['fm']['cid']) ? (int)$it['fm']['cid'] : 0;
    if ($cid > 0 && !isset($usedCid[$cid])) {
        $usedCid[$cid] = true;
        if ($cid > $maxCid) $maxCid = $cid;
    }
}
$assignedCid = [];
$fixCid = function ($item, $isPost) use (&$usedCid, &$maxCid, &$assignedCid, $warn) {
    $cid = isset($item['fm']['cid']) ? (int)$item['fm']['cid'] : 0;
    $file = ($isPost ? 'posts/' : 'pages/') . $item['file'];
    if ($cid > 0 && !isset($assignedCid[$cid])) {
        $assignedCid[$cid] = true;
        return $cid;
    }
    $maxCid++;
    $warn("{$file} 的 cid 缺失或重复，已自动分配为 {$maxCid}");
    $assignedCid[$maxCid] = true;
    return $maxCid;
};

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/* 保留已有文章的浏览量/评论数关联 */
$oldViews = [];
foreach ($pdo->query("SELECT cid, views FROM typecho_contents") as $r) {
    $oldViews[(int)$r['cid']] = (int)$r['views'];
}
if ($maxCid === 0) {
    $maxCid = (int)$pdo->query("SELECT COALESCE(MAX(cid), 0) FROM typecho_contents")->fetchColumn();
}
$authorId = (int)$pdo->query("SELECT uid FROM typecho_users ORDER BY uid ASC LIMIT 1")->fetchColumn();
if ($authorId <= 0) $authorId = 1;

/* ---------------- 写入数据库 ---------------- */

$pdo->beginTransaction();
try {
    /* 1) 清空内容相关表 */
    $pdo->exec("DELETE FROM typecho_relationships");
    $pdo->exec("DELETE FROM typecho_fields");
    $pdo->exec("DELETE FROM typecho_contents");
    $pdo->exec("DELETE FROM typecho_metas");

    /* 2) 分类 */
    if (count($categoriesIn) === 0) {
        $categoriesIn[] = ['name' => '默认分类', 'slug' => 'default', 'description' => '', 'order' => 1];
    }
    $catMap = [];       // name -> mid
    $catSlugUsed = [];
    $insertMeta = $pdo->prepare('INSERT INTO typecho_metas (name, slug, type, description, count, "order", parent) VALUES (?, ?, ?, ?, 0, ?, 0)');
    $orderIdx = 0;
    foreach ($categoriesIn as $c) {
        $name = trim((string)($c['name'] ?? ''));
        if ($name === '') continue;
        if (isset($catMap[$name])) continue;
        $orderIdx++;
        $slug = slugify_ascii($c['slug'] ?? $name);
        $slug = unique_slug($slug, $catSlugUsed, 'category-' . $orderIdx);
        $insertMeta->execute([$name, $slug, 'category', (string)($c['description'] ?? ''), (int)($c['order'] ?? $orderIdx)]);
        $catMap[$name] = (int)$pdo->lastInsertId();
    }
    $firstCatName = array_key_first($catMap);

    /* 3) 标签 */
    $tagMap = [];       // name -> mid
    $tagSlugUsed = [];
    $createTag = function ($name) use (&$tagMap, &$tagSlugUsed, $insertMeta, $warn) {
        $name = trim((string)$name);
        if ($name === '' || isset($tagMap[$name])) return;
        $slug = slugify_ascii($name);
        if ($slug === '') $slug = 'tag-' . (count($tagMap) + 1);
        $slug = unique_slug($slug, $tagSlugUsed, 'tag-' . (count($tagMap) + 1));
        $insertMeta->execute([$name, $slug, 'tag', '', 0]);
        $tagMap[$name] = (int)$pdo->lastInsertId();
    };
    foreach ($tagsIn as $t) {
        $name = trim((string)($t['name'] ?? ''));
        if ($name === '' || isset($tagMap[$name])) continue;
        $slug = slugify_ascii($t['slug'] ?? $name);
        if ($slug === '') $slug = 'tag-' . (count($tagMap) + 1);
        $slug = unique_slug($slug, $tagSlugUsed, 'tag-' . (count($tagMap) + 1));
        $insertMeta->execute([$name, $slug, 'tag', '', 0]);
        $tagMap[$name] = (int)$pdo->lastInsertId();
    }

    /* 4) 文章与页面 */
    $insertContent = $pdo->prepare('INSERT INTO typecho_contents
        (cid, title, slug, created, modified, text, "order", authorId, template, type, status, password, commentsNum, allowComment, allowPing, allowFeed, parent, views)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)');
    $insertField = $pdo->prepare('INSERT INTO typecho_fields (cid, name, type, str_value, int_value, float_value) VALUES (?, ?, ?, ?, 0, 0)');
    $insertRel = $pdo->prepare('INSERT OR IGNORE INTO typecho_relationships (cid, mid) VALUES (?, ?)');
    $countComments = $pdo->prepare('SELECT COUNT(*) FROM typecho_comments WHERE cid = ?');
    $slugUsed = [];     // 同一 type 内 slug 唯一（页面 URL 用到 slug）

    $saveItem = function ($item, $type) use (
        $pdo, $authorId, $catMap, $tagMap, $createTag, $firstCatName, $oldViews,
        $insertContent, $insertField, $insertRel, $countComments, $fixCid, $warn, &$slugUsed
    ) {
        $fm = $item['fm'];
        $cid = $fixCid($item, $type === 'post');
        $title = trim((string)$fm['title']);
        $slug = slugify_ascii($fm['slug'] ?? '');
        if ($slug === '' && $type === 'page') $slug = 'page-' . $cid;
        if ($slug === '' && $type === 'post') $slug = 'post-' . $cid;
        // 不同类型/条目 slug 去重
        $usedForType = $slugUsed[$type] ?? [];
        if (isset($usedForType[$slug])) {
            $n = 2;
            while (isset($usedForType[$slug . '-' . $n])) $n++;
            $slug .= '-' . $n;
        }
        $slugUsed[$type][$slug] = true;

        $status = (isset($fm['status']) && $fm['status'] === 'draft') ? 'draft' : 'publish';
        $created = parse_date_ts($fm['date'] ?? '', time());
        $modified = parse_date_ts($fm['updated'] ?? '', $created);
        if ($modified < $created) $modified = $created;

        $body = str_replace("\r\n", "\n", (string)$item['body']);
        $body = trim($body);
        $text = "<!--markdown-->" . $body;

        $template = $type === 'page' ? (string)($fm['template'] ?? '') : '';
        if ($type === 'page' && $template === '') $template = 'page.php';
        $order = $type === 'page' ? (int)($fm['order'] ?? 0) : 0;
        $allowComment = ($type === 'post') ? ((!isset($fm['allowComment']) || $fm['allowComment']) ? '1' : '0') : '0';
        $countComments->execute([$cid]);
        $commentsNum = (int)$countComments->fetchColumn();
        $views = $oldViews[$cid] ?? 0;

        $insertContent->execute([
            $cid, $title, $slug, $created, $modified, $text, $order, $authorId, $template,
            $type, $status, '', $commentsNum, $allowComment, '1', '1', $views,
        ]);

        // 自定义字段：封面(wzimg)、文章类型
        $cover = trim((string)($fm['cover'] ?? ''));
        if ($cover !== '') {
            $insertField->execute([$cid, 'wzimg', 'str', $cover]);
        }
        if ($type === 'post') {
            $articleType = (string)($fm['articleType'] ?? 'article');
            if ($articleType !== '' && $articleType !== 'article') {
                $insertField->execute([$cid, 'articleType', 'str', $articleType]);
            }
            // 分类
            $catName = trim((string)($fm['category'] ?? ''));
            if (!isset($catMap[$catName])) {
                if ($catName !== '') $warn("文章《{$title}》使用了不存在的分类「{$catName}」，已归入「{$firstCatName}」");
                $catName = $firstCatName;
            }
            if (isset($catMap[$catName])) {
                $insertRel->execute([$cid, $catMap[$catName]]);
            }
            // 标签
            $tags = $fm['tags'] ?? [];
            if (!is_array($tags)) $tags = preg_split('/[,，]/u', (string)$tags);
            $seen = [];
            foreach ($tags as $t) {
                $name = trim((string)$t);
                if ($name === '' || isset($seen[$name])) continue;
                $seen[$name] = true;
                if (!isset($tagMap[$name])) {
                    $createTag($name);
                    $warn("文章《{$title}》使用了未登记的标签「{$name}」，已自动创建");
                }
                $insertRel->execute([$cid, $tagMap[$name]]);
            }
        }
        return $status;
    };

    // 先按 cid 排序（保持顺序），再写入
    $sortItems = function ($items) {
        usort($items, function ($a, $b) {
            $ca = isset($a['fm']['cid']) ? (int)$a['fm']['cid'] : PHP_INT_MAX;
            $cb = isset($b['fm']['cid']) ? (int)$b['fm']['cid'] : PHP_INT_MAX;
            if ($ca === $cb) return strcmp($a['file'], $b['file']);
            return $ca <=> $cb;
        });
        return $items;
    };
    $postsIn = $sortItems($postsIn);
    $pagesIn = $sortItems($pagesIn);

    $publishedPosts = 0;
    $publishedPages = 0;
    foreach ($postsIn as $item) {
        $st = $saveItem($item, 'post');
        if ($st === 'publish') $publishedPosts++;
    }
    foreach ($pagesIn as $item) {
        $st = $saveItem($item, 'page');
        if ($st === 'publish') $publishedPages++;
    }

    /* 5) 元数据计数（仅统计已发布文章） */
    $pdo->exec("UPDATE typecho_metas SET count = (
        SELECT COUNT(*) FROM typecho_relationships r
        JOIN typecho_contents c ON c.cid = r.cid
        WHERE r.mid = typecho_metas.mid AND c.status = 'publish'
    )");

    /* 6) 清理不再存在的文章评论（草稿被隐藏时不会删除，草稿在 contents 里） */
    $pdo->exec('DELETE FROM typecho_comments WHERE cid NOT IN (SELECT cid FROM typecho_contents)');

    /* 7) 站点设置 */
    $setOption = function ($name, $value) use ($pdo) {
        $st = $pdo->prepare('UPDATE typecho_options SET value = ? WHERE name = ?');
        $st->execute([(string)$value, $name]);
        if ($st->rowCount() === 0) {
            $pdo->prepare('INSERT INTO typecho_options (name, user, value) VALUES (?, 0, ?)')->execute([$name, (string)$value]);
        }
    };
    $siteTitle = trim((string)($siteMeta['title'] ?? ''));
    if ($siteTitle !== '') $setOption('title', $siteTitle);
    if (isset($siteMeta['seoDescription'])) $setOption('description', (string)$siteMeta['seoDescription']);
    if (isset($siteMeta['keywords'])) $setOption('keywords', (string)$siteMeta['keywords']);

    /* 主题配置 theme:Cuckoo */
    $themeRow = $pdo->query("SELECT value FROM typecho_options WHERE name = 'theme:Cuckoo'")->fetchColumn();
    $themeConf = $themeRow ? json_decode($themeRow, true) : [];
    if (!is_array($themeConf)) $themeConf = [];
    if ($siteTitle !== '') $themeConf['webTitle'] = $siteTitle;
    // 主题「昵称」（侧边栏/页脚显示的名字），主题配置里的 title 会覆盖全局 title 选项
    if (isset($siteMeta['nickname']) && trim((string)$siteMeta['nickname']) !== '') $themeConf['title'] = trim((string)$siteMeta['nickname']);
    if (isset($siteMeta['describe'])) $themeConf['describe'] = (string)$siteMeta['describe'];
    if (isset($siteMeta['copy'])) $themeConf['copy'] = (string)$siteMeta['copy'];
    if (!empty($siteMeta['primaryColor'])) $themeConf['primaryColor'] = (string)$siteMeta['primaryColor'];
    if (!empty($siteMeta['accentColor'])) $themeConf['accentColor'] = (string)$siteMeta['accentColor'];
    $pdo->prepare("UPDATE typecho_options SET value = ? WHERE name = 'theme:Cuckoo'")
        ->execute([json_encode($themeConf, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, '[import] 失败: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "[import] 发布文章 {$publishedPosts} 篇，页面 {$publishedPages} 个，分类 " . count($catMap) . " 个，标签 " . count($tagMap) . " 个，音乐 " . count($music) . " 首\n";
