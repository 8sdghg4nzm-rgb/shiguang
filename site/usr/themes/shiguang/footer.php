<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
</main><!-- /.site-main -->

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-footer" href="<?php $this->options->siteUrl(); ?>">
                <span class="brand-mark" aria-hidden="true">拾</span>
                <span class="brand-text">
                    <strong><?php $this->options->title(); ?></strong>
                    <small>SHIGUANG NOTES</small>
                </span>
            </a>
            <p class="footer-desc"><?php $this->options->description(); ?></p>
        </div>

        <div class="footer-col">
            <h4>导航</h4>
            <ul>
                <li><a href="<?php $this->options->siteUrl(); ?>">首页</a></li>
                <?php \Widget\Contents\Page\Rows::allocWithAlias('footer')->to($footerPages); ?>
                <?php while ($footerPages->next()): ?>
                    <li><a href="<?php $footerPages->permalink(); ?>"><?php $footerPages->title(); ?></a></li>
                <?php endwhile; ?>
                <li><a href="<?php $this->options->feedUrl(); ?>">RSS 订阅</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>分类</h4>
            <ul>
                <?php \Widget\Metas\Category\Rows::allocWithAlias('footer')->to($footerCats); ?>
                <?php while ($footerCats->next()): ?>
                    <li><a href="<?php $footerCats->permalink(); ?>"><?php $footerCats->name(); ?><span><?php echo (int) $footerCats->count; ?></span></a></li>
                <?php endwhile; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h4>关于本站</h4>
            <ul>
                <li><a href="<?php $this->options->adminUrl('login.php'); ?>"><?php _e('后台管理'); ?></a></li>
                <li><a href="https://typecho.org" target="_blank" rel="noopener nofollow">Typecho 官网</a></li>
                <li><a href="<?php $this->options->commentsFeedUrl(); ?>">评论 RSS</a></li>
            </ul>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a> · 保留所有权利</p>
        <p class="footer-powered">由 <a href="https://typecho.org" target="_blank" rel="noopener nofollow">Typecho</a> 驱动 · 主题 <span>Shiguang Notes</span></p>
    </div>
    <?php $extra = sg_opt('footerExtra'); ?>
    <?php if ($extra !== ''): ?>
        <div class="container footer-extra"><p><?php echo htmlspecialchars($extra, ENT_QUOTES, 'UTF-8'); ?></p></div>
    <?php endif; ?>
</footer>

<button class="to-top" id="toTop" type="button" aria-label="返回顶部" title="返回顶部"><?php echo sg_icon('arrow-up'); ?></button>

<?php $this->footer(); ?>
<script src="<?php $this->options->themeUrl('static/js/main.js'); ?>" defer></script>
</body>
</html>
