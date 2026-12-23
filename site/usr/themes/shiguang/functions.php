<?php
/**
 * 拾光笔记 Shiguang Notes - 主题函数库
 *
 * @package Shiguang Notes
 * @author Shiguang
 * @version 1.0.0
 * @link https://typecho.org
 */

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * 主题后台配置项（外观 -> 设置）
 */
function themeConfig($form)
{
    $authorName = new \Typecho\Widget\Helper\Form\Element\Text(
        'authorName',
        null,
        '林间',
        _t('作者显示名'),
        _t('显示在首页作者名片、「关于」页面标题与文章页作者栏。')
    );
    $form->addInput($authorName);

    $heroTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'heroTitle',
        null,
        '慢下来，把日子过成文字。',
        _t('首页大标题'),
        _t('显示在首页顶部。用中文逗号「，」分隔会自动折成两行，第二行使用强调色。')
    );
    $form->addInput($heroTitle);

    $heroIntro = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'heroIntro',
        null,
        '这里记录关于技术、阅读与生活的思考。不追热点，只写值得反复读的东西。',
        _t('首页导语'),
        _t('大标题下方的一段简介，留空则使用「设置 -> 基本设置」里的站点描述。')
    );
    $form->addInput($heroIntro);

    $authorBio = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'authorBio',
        null,
        '独立开发者，长期主义者。喜欢在深夜写代码，也喜欢在清晨读闲书。',
        _t('作者简介'),
        _t('显示在文章页作者名片与「关于」页面。')
    );
    $form->addInput($authorBio);

    $footerExtra = new \Typecho\Widget\Helper\Form\Element\Text(
        'footerExtra',
        null,
        '',
        _t('页脚附加文字'),
        _t('例如备案号、版权声明等，显示在页脚版权信息下方。')
    );
    $form->addInput($footerExtra);
}

/**
 * 文章自定义字段（编辑文章页）
 */
function themeFields($layout)
{
    $cover = new \Typecho\Widget\Helper\Form\Element\Text(
        'cover',
        null,
        null,
        _t('封面图地址'),
        _t('填写图片 URL 或站内路径（如 /usr/uploads/covers/xxx.jpg）。留空则使用主题自带的自动封面。')
    );
    $layout->addItem($cover);

    $excerpt = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'excerpt',
        null,
        null,
        _t('文章摘要'),
        _t('用于首页卡片与文章页导语，留空则自动截取正文开头。')
    );
    $layout->addItem($excerpt);
}

/**
 * 读取主题配置项，未设置时返回默认值
 */
function sg_opt(string $name, string $default = ''): string
{
    $options = \Widget\Options::alloc();
    $value = $options->__get($name);
    return ($value === null || $value === '') ? $default : (string) $value;
}

/**
 * 站点作者显示名
 */
function sg_author_name(): string
{
    return sg_opt('authorName', '林间');
}

/**
 * 首页主标题（支持用「，」拆成两行，第二行高亮）
 */
function sg_hero_title(): void
{
    $title = sg_opt('heroTitle', '慢下来，把日子过成文字。');
    $pos = mb_strpos($title, '，', 0, 'UTF-8');

    if ($pos !== false && $pos < mb_strlen($title, 'UTF-8') - 1) {
        $line1 = mb_substr($title, 0, $pos + 1, 'UTF-8');
        $line2 = trim(mb_substr($title, $pos + 1, null, 'UTF-8'));
        echo htmlspecialchars($line1, ENT_QUOTES, 'UTF-8');
        echo '<span class="is-accent">' . htmlspecialchars($line2, ENT_QUOTES, 'UTF-8') . '</span>';
    } else {
        echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * 获取文章封面地址；未设置时按文章 ID 轮换主题自带的抽象封面
 */
function sg_cover($archive): string
{
    $cover = trim((string) $archive->fields->cover);
    if ($cover !== '') {
        return $cover;
    }

    $index = ((int) $archive->cid % 3) + 1;
    return \Widget\Options::alloc()->themeUrl('static/img/auto-' . $index . '.svg');
}

/**
 * 卡片/导语摘要
 */
function sg_card_excerpt($archive, int $length = 70): string
{
    $custom = trim((string) $archive->fields->excerpt);
    if ($custom !== '') {
        return \Typecho\Common::subStr($custom, 0, $length, '…');
    }

    $plain = trim(strip_tags((string) $archive->excerpt));
    return \Typecho\Common::subStr($plain, 0, $length, '…');
}

/**
 * 预计阅读时长（分钟）：中文按 400 字/分钟，英文按 300 词/分钟折算
 */
function sg_reading_time(?string $text): int
{
    $plain = preg_replace('/```.*?```/s', ' ', (string) $text);
    $plain = preg_replace('/```.*$/s', ' ', $plain);
    $plain = strip_tags($plain);
    $cjk = preg_match_all('/[\x{4e00}-\x{9fff}\x{3400}-\x{4dbf}]/u', $plain);
    $latin = preg_match_all('/[A-Za-z0-9]+/', $plain);
    $minutes = (int) ceil(($cjk + $latin * 1.4) / 400);
    return max(1, $minutes);
}

/**
 * 统计站点数据：post / category / tag / comment
 */
function sg_count(string $type): int
{
    $db = \Typecho\Db::get();

    try {
        switch ($type) {
            case 'post':
                $row = $db->fetchObject($db->select(['COUNT(*)' => 'num'])->from('table.contents')
                    ->where('type = ?', 'post')->where('status = ?', 'publish'));
                return (int) $row->num;
            case 'category':
                $row = $db->fetchObject($db->select(['COUNT(*)' => 'num'])->from('table.metas')
                    ->where('type = ?', 'category'));
                return (int) $row->num;
            case 'tag':
                $row = $db->fetchObject($db->select(['COUNT(*)' => 'num'])->from('table.metas')
                    ->where('type = ?', 'tag'));
                return (int) $row->num;
            case 'comment':
                $row = $db->fetchObject($db->select(['COUNT(*)' => 'num'])->from('table.comments')
                    ->where('type = ?', 'comment')->where('status = ?', 'approved'));
                return (int) $row->num;
        }
    } catch (\Exception $e) {
        return 0;
    }

    return 0;
}

/**
 * 按 slug 获取独立页面地址（用于首页「关于」入口）
 */
function sg_page_url(string $slug, string $fallback = ''): string
{
    try {
        $db = \Typecho\Db::get();
        $row = $db->fetchRow($db->select('cid', 'slug', 'type')->from('table.contents')
            ->where('slug = ?', $slug)->where('type = ?', 'page')->where('status = ?', 'publish')->limit(1));
        if ($row) {
            return \Typecho\Router::url('page', $row, \Widget\Options::alloc()->index);
        }
    } catch (\Exception $e) {
    }

    return $fallback !== '' ? $fallback : \Widget\Options::alloc()->siteUrl;
}

/**
 * 内联 SVG 图标库
 */
function sg_icon(string $name, string $class = ''): string
{
    $paths = [
        'search'         => '<circle cx="11" cy="11" r="7"/><path d="M20.5 20.5 16.2 16.2"/>',
        'sun'            => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6"/>',
        'moon'           => '<path d="M20.5 13.2A8.6 8.6 0 1 1 10.8 3.5a7 7 0 0 0 9.7 9.7Z"/>',
        'menu'           => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'          => '<path d="M6 6l12 12M18 6 6 18"/>',
        'arrow-right'    => '<path d="M4.5 12h15M13.5 6l6 6-6 6"/>',
        'arrow-down'     => '<path d="M12 4.5v15M6 13.5l6 6 6-6"/>',
        'arrow-up'       => '<path d="M12 19.5v-15M6 10.5l6-6 6 6"/>',
        'arrow-up-right' => '<path d="M7 17 17 7M8.5 7H17v8.5"/>',
        'chevron-left'   => '<path d="M14.5 5.5 8 12l6.5 6.5"/>',
        'chevron-right'  => '<path d="M9.5 5.5 16 12l-6.5 6.5"/>',
        'clock'          => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.2V12l3.3 2"/>',
        'comment'        => '<path d="M20.5 11.6a7.9 7.9 0 0 1-8.1 7.8 8.4 8.4 0 0 1-3.4-.7L4 20l1.3-4.2a7.5 7.5 0 0 1-1.3-4.2A7.9 7.9 0 0 1 12.1 3.8a7.9 7.9 0 0 1 8.4 7.8Z"/>',
        'calendar'       => '<rect x="4" y="5.5" width="16" height="15" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
        'folder'         => '<path d="M3.5 7.5a2 2 0 0 1 2-2h4l2 2.4h7a2 2 0 0 1 2 2v8.6a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2Z"/>',
        'tag'            => '<path d="M3.8 11.2V4.8a1 1 0 0 1 1-1h6.4a1 1 0 0 1 .7.3l8 8a1 1 0 0 1 0 1.4l-6.4 6.4a1 1 0 0 1-1.4 0l-8-8a1 1 0 0 1-.3-.7Z"/><circle cx="8.2" cy="8.2" r="1.3"/>',
        'rss'            => '<path d="M5 11.5a7.5 7.5 0 0 1 7.5 7.5M5 5a14 14 0 0 1 14 14"/><circle cx="6" cy="18" r="1.6" fill="currentColor" stroke="none"/>',
        'mail'           => '<rect x="3.5" y="5.5" width="17" height="13" rx="3"/><path d="m4.5 7.5 7.5 5.6 7.5-5.6"/>',
        'book'           => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15.5H6.5A2.5 2.5 0 0 0 4 21Z"/><path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20"/>',
        'edit'           => '<path d="M4 20h4.2L19.4 8.8a2.1 2.1 0 0 0 0-3l-1.2-1.2a2.1 2.1 0 0 0-3 0L4 15.8Z"/><path d="m13.8 6.2 4 4"/>',
        'spark'          => '<path d="M12 3.5 14 9l5.5 2L14 13l-2 5.5L10 13l-5.5-2L10 9Z"/>',
        'heart'          => '<path d="M12 20.2S4 15.3 4 9.6A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8 2.6c0 5.7-8 10.6-8 10.6Z"/>',
    ];

    if (!isset($paths[$name])) {
        return '';
    }

    return '<svg class="icon ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

/**
 * 输出文章卡片（首页、分类、标签、搜索、相关文章共用）
 */
function sg_post_card($archive, string $extraClass = ''): void
{
    $permalink = htmlspecialchars($archive->permalink, ENT_QUOTES, 'UTF-8');
    $title     = htmlspecialchars($archive->title, ENT_QUOTES, 'UTF-8');
    $cover     = htmlspecialchars(sg_cover($archive), ENT_QUOTES, 'UTF-8');
    $cats      = $archive->categories;
    $catName   = !empty($cats) ? $cats[0]['name'] : '';
    $catUrl    = !empty($cats) ? htmlspecialchars($cats[0]['permalink'], ENT_QUOTES, 'UTF-8') : '';
    $text      = (string) ($archive->text ?? '');
    $minutes   = sg_reading_time($text);
    ?>
    <article class="post-card <?php echo $extraClass; ?>">
        <a class="card-cover" href="<?php echo $permalink; ?>" tabindex="-1" aria-hidden="true">
            <img src="<?php echo $cover; ?>" alt="" loading="lazy" width="1200" height="750">
        </a>
        <div class="card-body">
            <div class="card-meta-top">
                <?php if ($catName !== ''): ?>
                    <a class="card-cat" href="<?php echo $catUrl; ?>"><?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endif; ?>
                <time datetime="<?php $archive->date('c'); ?>"><?php $archive->date('Y-m-d'); ?></time>
            </div>
            <h3 class="card-title"><a href="<?php echo $permalink; ?>"><?php echo $title; ?></a></h3>
            <p class="card-excerpt"><?php echo htmlspecialchars(sg_card_excerpt($archive, 62), ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="card-foot">
                <span class="card-read"><?php echo sg_icon('clock'); ?>约 <?php echo $minutes; ?> 分钟</span>
                <span class="card-comments"><?php echo sg_icon('comment'); ?><?php echo (int) $archive->commentsNum; ?></span>
                <span class="card-more" aria-hidden="true"><?php echo sg_icon('arrow-right'); ?></span>
            </div>
        </div>
    </article>
    <?php
}

/**
 * 自定义评论列表渲染（由 $comments->listComments() 回调）
 */
function threadedComments($comments, $options)
{
    $isOwner = $comments->authorId && $comments->authorId == $comments->ownerId;
    $isUser  = $comments->authorId && $comments->authorId != $comments->ownerId;
    $class   = 'comment-item';
    if ($comments->levels > 0) {
        $class .= ' is-child';
    }
    if ($isOwner) {
        $class .= ' by-author';
    } elseif ($isUser) {
        $class .= ' by-user';
    }

    $authorName = trim((string) $comments->author) !== '' ? $comments->author : _t('访客');
    $initial = mb_substr($authorName, 0, 1, 'UTF-8');
    ?>
    <li id="<?php $comments->theId(); ?>" class="<?php echo $class; ?>">
        <div class="comment-avatar" aria-hidden="true"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="comment-main">
            <div class="comment-head">
                <cite class="comment-author"><?php $comments->author(); ?></cite>
                <?php if ($isOwner): ?><span class="comment-badge"><?php _e('博主'); ?></span><?php endif; ?>
                <a class="comment-date" href="<?php $comments->permalink(); ?>">
                    <time datetime="<?php $comments->date('c'); ?>"><?php $comments->date('Y-m-d H:i'); ?></time>
                </a>
            </div>
            <div class="comment-text"><?php $comments->content(); ?></div>
            <div class="comment-actions"><?php $comments->reply(_t('回复')); ?></div>
            <?php if ($comments->children): ?>
                <div class="comment-children"><?php $comments->threadedComments(); ?></div>
            <?php endif; ?>
        </div>
    </li>
    <?php
}
