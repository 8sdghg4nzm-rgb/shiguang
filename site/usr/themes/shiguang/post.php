<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>
<?php
$cats = $this->categories;
$cat  = !empty($cats) ? $cats[0] : null;
$cover = sg_cover($this);
?>

<article class="article container" itemscope itemtype="http://schema.org/BlogPosting">
    <header class="article-head">
        <nav class="crumbs" aria-label="面包屑导航">
            <a href="<?php $this->options->siteUrl(); ?>">首页</a>
            <?php echo sg_icon('chevron-right'); ?>
            <?php if ($cat): ?>
                <a href="<?php echo htmlspecialchars($cat['permalink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?></a>
                <?php echo sg_icon('chevron-right'); ?>
            <?php endif; ?>
            <span aria-current="page">正文</span>
        </nav>

        <div class="article-kicker">
            <?php if ($cat): ?>
                <a class="card-cat" href="<?php echo htmlspecialchars($cat['permalink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endif; ?>
            <time datetime="<?php $this->date('c'); ?>"><?php $this->date('Y年m月d日'); ?></time>
            <span class="kicker-dot"></span>
            <span>约 <?php echo sg_reading_time($this->text); ?> 分钟读完</span>
        </div>

        <h1 class="article-title" itemprop="headline"><?php $this->title(); ?></h1>

        <?php $lead = trim((string) $this->fields->excerpt); ?>
        <?php if ($lead !== ''): ?>
            <p class="article-lead"><?php echo htmlspecialchars($lead, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <div class="article-meta">
            <a class="meta-author" href="<?php echo htmlspecialchars(sg_page_url('about'), ENT_QUOTES, 'UTF-8'); ?>" rel="author">
                <img src="<?php $this->options->themeUrl('static/img/avatar.svg'); ?>" alt="" width="44" height="44">
                <span>
                    <strong><?php $this->author(); ?></strong>
                    <small><?php _e('发布于'); ?> <?php $this->date('Y-m-d'); ?></small>
                </span>
            </a>
            <div class="meta-stats">
                <a href="#comments"><?php echo sg_icon('comment'); ?><?php $this->commentsNum('暂无评论', '1 条评论', '%d 条评论'); ?></a>
            </div>
        </div>
    </header>

    <figure class="article-cover">
        <img src="<?php echo htmlspecialchars($cover, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php $this->title(); ?>" width="1200" height="750">
    </figure>

    <div class="article-layout">
        <div class="article-body prose" id="articleBody" itemprop="articleBody">
            <?php $this->content(); ?>
        </div>
    </div>

    <footer class="article-foot">
        <div class="article-tags">
            <span class="tags-label"><?php echo sg_icon('tag'); ?>标签</span>
            <div class="tags-list"><?php $this->tags(' ', true, '暂无标签'); ?></div>
        </div>
        <div class="article-share">
            <span class="tags-label"><?php echo sg_icon('heart'); ?>觉得有用？</span>
            <button class="like-btn" id="likeBtn" type="button" data-key="post-<?php $this->cid(); ?>">
                <?php echo sg_icon('heart'); ?><span>点个赞</span><em>0</em>
            </button>
        </div>
    </footer>
</article>

<?php $this->related(3)->to($related); ?>
<?php if ($related->have()): ?>
    <section class="container section related-section" aria-label="相关文章">
        <div class="section-head">
            <div>
                <p class="eyebrow">KEEP READING</p>
                <h2 class="section-title">相关文章</h2>
            </div>
        </div>
        <div class="post-grid">
            <?php while ($related->next()): ?>
                <?php sg_post_card($related); ?>
            <?php endwhile; ?>
        </div>
    </section>
<?php endif; ?>

<section class="container section article-tail">
    <div class="author-card">
        <img class="author-avatar" src="<?php $this->options->themeUrl('static/img/avatar.svg'); ?>" alt="<?php echo htmlspecialchars(sg_author_name(), ENT_QUOTES, 'UTF-8'); ?>" width="88" height="88" loading="lazy">
        <div class="author-info">
            <p class="eyebrow">WRITTEN BY</p>
            <h3><?php $this->author(); ?></h3>
            <p><?php echo htmlspecialchars(sg_opt('authorBio', '独立开发者，长期主义者。喜欢在深夜写代码，也喜欢在清晨读闲书。'), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <a class="btn btn-ghost" href="<?php echo htmlspecialchars(sg_page_url('about'), ENT_QUOTES, 'UTF-8'); ?>">关于我<?php echo sg_icon('arrow-right'); ?></a>
    </div>

    <nav class="post-nav" aria-label="上下篇导航">
        <div class="post-nav-item is-prev">
            <span class="post-nav-label"><?php echo sg_icon('chevron-left'); ?>上一篇</span>
            <?php $this->thePrev('%s', '<span class="post-nav-empty">已经是第一篇了</span>'); ?>
        </div>
        <div class="post-nav-item is-next">
            <span class="post-nav-label">下一篇<?php echo sg_icon('chevron-right'); ?></span>
            <?php $this->theNext('%s', '<span class="post-nav-empty">已经是最后一篇了</span>'); ?>
        </div>
    </nav>
</section>

<?php $this->need('comments.php'); ?>
<?php $this->need('footer.php'); ?>
