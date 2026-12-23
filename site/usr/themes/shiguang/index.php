<?php
/**
 * 拾光笔记 - 首页 / 分类 / 标签 / 搜索 / 日期归档 列表
 *
 * @package Shiguang Notes
 * @author Shiguang
 * @version 1.0.0
 * @link https://typecho.org
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$isHome = $this->is('index') && $this->getCurrentPage() <= 1;
?>

<?php if ($isHome && $this->have()): ?>
    <?php $this->next(); // 第一篇文章作为首页头条 ?>
    <section class="hero container" aria-label="首页推荐">
        <div class="hero-copy">
            <p class="eyebrow"><span class="eyebrow-dot"></span>PERSONAL BLOG · EST. 2026</p>
            <h1 class="hero-title"><?php sg_hero_title(); ?></h1>
            <p class="hero-lead"><?php echo htmlspecialchars(sg_opt('heroIntro', $this->options->description), ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="#latest">开始阅读<?php echo sg_icon('arrow-down'); ?></a>
                <a class="btn btn-ghost" href="#categories">浏览分类</a>
            </div>
            <dl class="hero-stats">
                <div><dt><?php echo sg_count('post'); ?></dt><dd>篇文章</dd></div>
                <div><dt><?php echo sg_count('category'); ?></dt><dd>个分类</dd></div>
                <div><dt><?php echo sg_count('tag'); ?></dt><dd>枚标签</dd></div>
            </dl>
        </div>

        <div class="hero-feature">
            <?php
            $fPermalink = htmlspecialchars($this->permalink, ENT_QUOTES, 'UTF-8');
            $fTitle     = htmlspecialchars($this->title, ENT_QUOTES, 'UTF-8');
            $fCover     = htmlspecialchars(sg_cover($this), ENT_QUOTES, 'UTF-8');
            $fCats      = $this->categories;
            ?>
            <article class="feature-card">
                <a class="feature-cover" href="<?php echo $fPermalink; ?>" tabindex="-1" aria-hidden="true">
                    <img src="<?php echo $fCover; ?>" alt="" width="1200" height="750">
                    <span class="feature-badge">最新发布</span>
                </a>
                <div class="feature-body">
                    <div class="card-meta-top">
                        <?php if (!empty($fCats)): ?>
                            <a class="card-cat" href="<?php echo htmlspecialchars($fCats[0]['permalink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($fCats[0]['name'], ENT_QUOTES, 'UTF-8'); ?></a>
                        <?php endif; ?>
                        <time datetime="<?php $this->date('c'); ?>"><?php $this->date('Y-m-d'); ?></time>
                    </div>
                    <h2 class="feature-title"><a href="<?php echo $fPermalink; ?>"><?php echo $fTitle; ?></a></h2>
                    <p class="feature-excerpt"><?php echo htmlspecialchars(sg_card_excerpt($this, 56), ENT_QUOTES, 'UTF-8'); ?></p>
                    <div class="feature-foot">
                        <span><?php echo sg_icon('clock'); ?>约 <?php echo sg_reading_time($this->text); ?> 分钟读完</span>
                        <a class="feature-more" href="<?php echo $fPermalink; ?>" aria-label="阅读全文"><?php echo sg_icon('arrow-up-right'); ?></a>
                    </div>
                </div>
            </article>
        </div>
    </section>
<?php endif; ?>

<?php if ($isHome): ?>
    <section class="cat-strip container" id="categories" aria-label="文章分类">
        <a class="cat-chip is-active" href="<?php $this->options->siteUrl(); ?>">全部<span><?php echo sg_count('post'); ?></span></a>
        <?php \Widget\Metas\Category\Rows::alloc()->to($categories); ?>
        <?php while ($categories->next()): ?>
            <a class="cat-chip" href="<?php $categories->permalink(); ?>"><?php $categories->name(); ?><span><?php echo (int) $categories->count; ?></span></a>
        <?php endwhile; ?>
    </section>
<?php endif; ?>

<section class="container section" id="latest">
    <div class="section-head">
        <div>
            <p class="eyebrow"><?php echo $isHome ? 'LATEST STORIES' : 'ARCHIVE'; ?></p>
            <h2 class="section-title">
                <?php if ($isHome): ?>
                    最新文章
                <?php else: ?>
                    <?php $this->archiveTitle([
                        'category' => _t('分类：%s'),
                        'search'   => _t('搜索：%s'),
                        'tag'      => _t('标签：%s'),
                        'author'   => _t('作者：%s'),
                    ], '', ''); ?>
                <?php endif; ?>
            </h2>
            <?php $archiveDesc = $this->getArchiveDescription(); ?>
            <?php if (!$isHome && !empty($archiveDesc)): ?>
                <p class="section-desc"><?php echo htmlspecialchars($archiveDesc, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>
        <?php if (!$isHome): ?>
            <a class="text-link" href="<?php $this->options->siteUrl(); ?>"><?php echo sg_icon('chevron-left'); ?>返回首页</a>
        <?php endif; ?>
    </div>

    <?php if ($this->have()): ?>
        <div class="post-grid">
            <?php while ($this->next()): ?>
                <?php sg_post_card($this); ?>
            <?php endwhile; ?>
        </div>
        <nav class="pagination-wrap" aria-label="分页导航">
            <?php $this->pageNav(
                sg_icon('chevron-left') . '<span>上一页</span>',
                '<span>下一页</span>' . sg_icon('chevron-right'),
                2,
                '…',
                ['wrapTag' => 'ul', 'wrapClass' => 'pagination', 'itemTag' => 'li']
            ); ?>
        </nav>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-mark" aria-hidden="true">?</div>
            <h3>没有找到内容</h3>
            <p><?php echo $isHome ? '这里还没有文章，去后台写下第一篇吧。' : '换个关键词或分类试试看。'; ?></p>
            <form class="empty-search" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
                <label class="sr-only" for="empty-search-input">搜索文章</label>
                <input type="search" id="empty-search-input" name="s" placeholder="输入关键词搜索…" required>
                <button class="btn btn-primary" type="submit">搜索</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<?php if ($isHome): ?>
    <?php $bio = sg_opt('authorBio', '独立开发者，长期主义者。喜欢在深夜写代码，也喜欢在清晨读闲书。'); ?>
    <section class="container section home-about">
        <div class="about-card">
            <div class="about-avatar">
                <img src="<?php $this->options->themeUrl('static/img/avatar.svg'); ?>" alt="<?php echo htmlspecialchars(sg_author_name(), ENT_QUOTES, 'UTF-8'); ?>" width="96" height="96" loading="lazy">
            </div>
            <div class="about-copy">
                <p class="eyebrow">ABOUT THE AUTHOR</p>
                <h2 class="section-title">你好，我是<?php echo htmlspecialchars(sg_author_name(), ENT_QUOTES, 'UTF-8'); ?></h2>
                <p><?php echo htmlspecialchars($bio, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <a class="btn btn-dark" href="<?php echo htmlspecialchars(sg_page_url('about'), ENT_QUOTES, 'UTF-8'); ?>">了解更多<?php echo sg_icon('arrow-right'); ?></a>
        </div>
    </section>
<?php endif; ?>

<?php $this->need('footer.php'); ?>
