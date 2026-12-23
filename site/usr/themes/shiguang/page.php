<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<article class="article page-article container" itemscope itemtype="http://schema.org/BlogPosting">
    <header class="article-head is-page">
        <nav class="crumbs" aria-label="面包屑导航">
            <a href="<?php $this->options->siteUrl(); ?>">首页</a>
            <?php echo sg_icon('chevron-right'); ?>
            <span aria-current="page"><?php $this->title(); ?></span>
        </nav>
        <p class="eyebrow">PAGE</p>
        <h1 class="article-title" itemprop="headline"><?php $this->title(); ?></h1>
        <?php $lead = trim((string) $this->fields->excerpt); ?>
        <?php if ($lead !== ''): ?>
            <p class="article-lead"><?php echo htmlspecialchars($lead, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
    </header>

    <div class="article-body prose" id="articleBody" itemprop="articleBody">
        <?php $this->content(); ?>
    </div>
</article>

<?php $this->need('comments.php'); ?>
<?php $this->need('footer.php'); ?>
