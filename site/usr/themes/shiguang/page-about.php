<?php
/**
 * 关于我：个人名片 + 正文介绍
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$authorName = sg_author_name();
$bio = sg_opt('authorBio', '独立开发者，长期主义者。喜欢在深夜写代码，也喜欢在清晨读闲书。');
?>

<section class="container about-hero">
    <div class="about-hero-copy">
        <p class="eyebrow"><span class="eyebrow-dot"></span>ABOUT ME · 关于我</p>
        <h1 class="page-hero-title">你好，<br>我是<span class="is-accent"><?php echo htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8'); ?></span>。</h1>
        <p class="about-hero-lead"><?php echo htmlspecialchars($bio, ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="about-chips">
            <span class="cat-chip is-static">独立开发</span>
            <span class="cat-chip is-static">长期写作</span>
            <span class="cat-chip is-static">阅读</span>
            <span class="cat-chip is-static">咖啡</span>
            <span class="cat-chip is-static">城市漫步</span>
        </div>
        <div class="about-stats">
            <div><strong><?php echo sg_count('post'); ?></strong><span>篇文章</span></div>
            <div><strong><?php echo sg_count('category'); ?></strong><span>个分类</span></div>
            <div><strong><?php echo sg_count('comment'); ?></strong><span>条留言</span></div>
        </div>
    </div>
    <div class="about-hero-art">
        <div class="about-ring ring-1" aria-hidden="true"></div>
        <div class="about-ring ring-2" aria-hidden="true"></div>
        <img class="about-portrait" src="<?php $this->options->themeUrl('static/img/avatar.svg'); ?>" alt="<?php echo htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8'); ?>" width="260" height="260">
        <span class="about-sticker sticker-1">EST. 2026</span>
        <span class="about-sticker sticker-2"><?php echo sg_icon('edit'); ?>持续写作中</span>
        <span class="about-sticker sticker-3"><?php echo sg_icon('heart'); ?>保持好奇</span>
    </div>
</section>

<section class="container section about-body-wrap">
    <div class="about-body prose" id="articleBody">
        <?php $this->content(); ?>
    </div>
</section>

<section class="container section">
    <div class="about-cta">
        <div>
            <p class="eyebrow">SAY HELLO</p>
            <h2 class="section-title">有想法，欢迎来聊。</h2>
            <p>可以通过文章下方的评论区留言，或者给我发邮件。</p>
        </div>
        <div class="about-cta-actions">
            <a class="btn btn-primary" href="<?php $this->options->siteUrl(); ?>#latest"><?php echo sg_icon('book'); ?>读读我的文章</a>
            <a class="btn btn-ghost" href="<?php echo htmlspecialchars(sg_page_url('archive'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo sg_icon('calendar'); ?>按时间逛一逛</a>
        </div>
    </div>
</section>

<?php $this->need('footer.php'); ?>
