<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="<?php $this->options->charset(); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?php $this->archiveTitle([
            'category' => _t('分类：%s'),
            'search'   => _t('搜索：%s'),
            'tag'      => _t('标签：%s'),
            'author'   => _t('作者：%s'),
        ], '', ' · '); ?><?php $this->options->title(); ?><?php if ($this->is('index') && $this->getCurrentPage() <= 1): ?> — <?php $this->options->description(); ?><?php endif; ?></title>
    <script>
        (function () {
            var t = null;
            try {
                var q = new URLSearchParams(window.location.search).get('theme');
                if (q === 'dark' || q === 'light') {
                    t = q;
                    localStorage.setItem('sg-theme', t);
                } else {
                    t = localStorage.getItem('sg-theme');
                }
            } catch (e) {}
            if (!t) {
                t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="icon" type="image/svg+xml" href="<?php $this->options->themeUrl('static/img/favicon.svg'); ?>">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('static/css/style.css'); ?>">
    <?php $this->header(); ?>
</head>
<body class="<?php echo $this->is('post') ? 'is-post' : ($this->is('page') ? 'is-page' : 'is-archive'); ?>">
<div class="reading-progress" id="readingProgress" aria-hidden="true"></div>

<a class="skip-link" href="#main">跳到正文</a>

<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a class="brand" href="<?php $this->options->siteUrl(); ?>" aria-label="<?php $this->options->title(); ?> 首页">
            <span class="brand-mark" aria-hidden="true">拾</span>
            <span class="brand-text">
                <strong><?php $this->options->title(); ?></strong>
                <small>SHIGUANG NOTES</small>
            </span>
        </a>

        <nav class="site-nav" id="siteNav" aria-label="主导航">
            <a href="<?php $this->options->siteUrl(); ?>" class="<?php echo $this->is('index') ? 'is-active' : ''; ?>">首页</a>
            <?php \Widget\Contents\Page\Rows::alloc()->to($pages); ?>
            <?php while ($pages->next()): ?>
                <a href="<?php $pages->permalink(); ?>" class="<?php echo $this->is('page', $pages->slug) ? 'is-active' : ''; ?>"><?php $pages->title(); ?></a>
            <?php endwhile; ?>
            <form class="nav-search" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
                <label class="sr-only" for="nav-search-input">搜索文章</label>
                <input type="search" id="nav-search-input" name="s" placeholder="搜索文章…" required>
                <button type="submit" aria-label="搜索"><?php echo sg_icon('search'); ?></button>
            </form>
        </nav>

        <div class="header-tools">
            <form class="search-form" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
                <label class="sr-only" for="sg-search">搜索文章</label>
                <input type="search" id="sg-search" name="s" placeholder="搜索文章…" autocomplete="off" required>
                <button type="submit" aria-label="搜索"><?php echo sg_icon('search'); ?></button>
            </form>
            <button class="icon-btn theme-toggle" id="themeToggle" type="button" aria-label="切换深浅色模式" title="切换深浅色模式">
                <span class="icon-sun"><?php echo sg_icon('sun'); ?></span>
                <span class="icon-moon"><?php echo sg_icon('moon'); ?></span>
            </button>
            <button class="icon-btn nav-toggle" id="navToggle" type="button" aria-label="展开菜单" aria-expanded="false" aria-controls="siteNav">
                <span class="icon-menu"><?php echo sg_icon('menu'); ?></span>
                <span class="icon-close"><?php echo sg_icon('close'); ?></span>
            </button>
        </div>
    </div>
</header>

<main class="site-main" id="main">
