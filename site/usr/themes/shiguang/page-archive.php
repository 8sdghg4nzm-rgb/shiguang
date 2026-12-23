<?php
/**
 * 归档时间线：按年份展示全部文章
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<section class="container page-hero">
    <p class="eyebrow"><span class="eyebrow-dot"></span>ARCHIVE · 时间线</p>
    <h1 class="page-hero-title"><?php $this->title(); ?></h1>
    <div class="page-hero-desc prose"><?php $this->content(); ?></div>
    <div class="archive-summary">
        <span><strong><?php echo sg_count('post'); ?></strong> 篇文章</span>
        <span><strong><?php echo sg_count('category'); ?></strong> 个分类</span>
        <span><strong><?php echo sg_count('tag'); ?></strong> 枚标签</span>
        <span><strong><?php echo sg_count('comment'); ?></strong> 条评论</span>
    </div>
</section>

<section class="container section archive-section">
    <?php $allPosts = \Widget\Contents\Post\Recent::alloc(['pageSize' => 200]); ?>
    <?php $currentYear = null; $open = false; ?>
    <div class="timeline">
        <?php while ($allPosts->next()): ?>
            <?php $year = $allPosts->date->format('Y'); ?>
            <?php if (!$open || $year !== $currentYear): ?>
                <?php if ($open): ?></ul></section><?php endif; ?>
                <?php $currentYear = $year; $open = true; ?>
                <section class="timeline-year">
                    <header class="timeline-year-head">
                        <h2><?php echo htmlspecialchars($year, ENT_QUOTES, 'UTF-8'); ?></h2>
                        <span>YEAR</span>
                    </header>
                    <ul class="timeline-list">
            <?php endif; ?>
                        <li class="timeline-item">
                            <time datetime="<?php $allPosts->date('Y-m-d'); ?>"><?php $allPosts->date('m-d'); ?></time>
                            <span class="timeline-dot" aria-hidden="true"></span>
                            <div class="timeline-main">
                                <h3><a href="<?php $allPosts->permalink(); ?>"><?php $allPosts->title(); ?></a></h3>
                                <p class="timeline-meta">
                                    <?php $allPosts->category(' / '); ?>
                                    <span>·</span>
                                    <?php echo sg_icon('clock'); ?>约 <?php echo sg_reading_time($allPosts->text); ?> 分钟
                                </p>
                            </div>
                            <span class="timeline-arrow" aria-hidden="true"><?php echo sg_icon('arrow-up-right'); ?></span>
                        </li>
        <?php endwhile; ?>
        <?php if ($open): ?></ul></section><?php endif; ?>
    </div>

    <?php if (!$open): ?>
        <div class="empty-state">
            <h3>还没有文章</h3>
            <p>去后台写下第一篇吧。</p>
        </div>
    <?php endif; ?>
</section>

<?php $this->need('footer.php'); ?>
