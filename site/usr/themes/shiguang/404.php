<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<section class="container error-page">
    <p class="error-code" aria-hidden="true">404</p>
    <p class="eyebrow">LOST IN PAGES</p>
    <h1 class="section-title">这一页走丢了</h1>
    <p class="error-desc">你想访问的页面可能已被移动或删除。不妨回到首页，或者搜索一下？</p>
    <form class="error-search" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
        <label class="sr-only" for="error-search-input">搜索文章</label>
        <input type="search" id="error-search-input" name="s" placeholder="输入关键词搜索文章…" required>
        <button class="btn btn-primary" type="submit"><?php echo sg_icon('search'); ?>搜索</button>
    </form>
    <a class="btn btn-ghost" href="<?php $this->options->siteUrl(); ?>"><?php echo sg_icon('chevron-left'); ?>返回首页</a>
</section>

<?php $this->need('footer.php'); ?>
