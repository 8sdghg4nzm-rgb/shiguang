/* 拾光笔记 - 交互脚本 */
(function () {
    'use strict';

    var doc = document;
    var root = doc.documentElement;

    function $(selector, scope) {
        return (scope || doc).querySelector(selector);
    }

    function $$(selector, scope) {
        return Array.prototype.slice.call((scope || doc).querySelectorAll(selector));
    }

    /* ---------- 顶部导航滚动状态 / 阅读进度 / 返回顶部 ---------- */
    var header = $('#siteHeader');
    var toTop = $('#toTop');
    var progress = $('#readingProgress');
    var articleBody = $('#articleBody');
    var isPost = doc.body.classList.contains('is-post');
    var ticking = false;

    function updateOnScroll() {
        var y = window.pageYOffset || root.scrollTop || 0;

        if (header) {
            header.classList.toggle('is-scrolled', y > 8);
        }

        if (toTop) {
            toTop.classList.toggle('is-visible', y > 560);
        }

        if (progress && isPost && articleBody) {
            var rect = articleBody.getBoundingClientRect();
            var vh = window.innerHeight || root.clientHeight;
            var total = rect.height - vh * 0.55;
            var read = vh * 0.35 - rect.top;
            var pct = total > 0 ? Math.min(1, Math.max(0, read / total)) : 0;
            progress.style.width = (pct * 100).toFixed(1) + '%';
        }

        ticking = false;
    }

    function requestTick() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(updateOnScroll);
        }
    }

    window.addEventListener('scroll', requestTick, { passive: true });
    window.addEventListener('resize', requestTick);
    updateOnScroll();

    if (toTop) {
        toTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ---------- 深浅色切换 ---------- */
    var themeToggle = $('#themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try {
                localStorage.setItem('sg-theme', next);
            } catch (e) {}
        });
    }

    /* ---------- 移动端导航 ---------- */
    var navToggle = $('#navToggle');
    var nav = $('#siteNav');

    function closeNav() {
        if (!nav || !nav.classList.contains('is-open')) {
            return;
        }
        nav.classList.remove('is-open');
        doc.body.classList.remove('nav-open');
        if (navToggle) {
            navToggle.setAttribute('aria-expanded', 'false');
        }
    }

    if (navToggle && nav) {
        navToggle.addEventListener('click', function () {
            var open = nav.classList.toggle('is-open');
            doc.body.classList.toggle('nav-open', open);
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        doc.addEventListener('click', function (e) {
            if (!nav.classList.contains('is-open')) {
                return;
            }
            if (!nav.contains(e.target) && !navToggle.contains(e.target)) {
                closeNav();
            }
        });

        doc.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeNav();
            }
        });
    }

    /* ---------- 点赞（本地存储，刷新不丢） ---------- */
    var likeBtn = $('#likeBtn');
    if (likeBtn) {
        var storageKey = 'sg-likes';
        var postKey = likeBtn.getAttribute('data-key') || 'post';
        var store = {};

        try {
            store = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
        } catch (e) {
            store = {};
        }

        var countEl = likeBtn.querySelector('em');
        var state = store[postKey] || { liked: false, count: 0 };

        function renderLike() {
            likeBtn.classList.toggle('is-liked', !!state.liked);
            if (countEl) {
                countEl.textContent = String(state.count || 0);
            }
            likeBtn.setAttribute('aria-pressed', state.liked ? 'true' : 'false');
        }

        renderLike();

        likeBtn.addEventListener('click', function () {
            if (state.liked) {
                state.liked = false;
                state.count = Math.max(0, (state.count || 1) - 1);
            } else {
                state.liked = true;
                state.count = (state.count || 0) + 1;
                likeBtn.classList.remove('is-bump');
                void likeBtn.offsetWidth;
                likeBtn.classList.add('is-bump');
            }
            store[postKey] = state;
            try {
                localStorage.setItem(storageKey, JSON.stringify(store));
            } catch (e) {}
            renderLike();
        });
    }

    /* ---------- 代码块一键复制 ---------- */
    $$('.prose pre').forEach(function (pre) {
        var code = pre.querySelector('code');
        if (!code) {
            return;
        }
        var btn = doc.createElement('button');
        btn.type = 'button';
        btn.className = 'code-copy';
        btn.textContent = '复制';
        btn.setAttribute('aria-label', '复制代码');

        btn.addEventListener('click', function () {
            var text = code.innerText;
            var done = function () {
                btn.textContent = '已复制';
                btn.classList.add('is-done');
                setTimeout(function () {
                    btn.textContent = '复制';
                    btn.classList.remove('is-done');
                }, 1600);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function () { fallbackCopy(text, done); });
            } else {
                fallbackCopy(text, done);
            }
        });

        pre.appendChild(btn);
    });

    function fallbackCopy(text, done) {
        var ta = doc.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        doc.body.appendChild(ta);
        ta.select();
        try {
            doc.execCommand('copy');
            done();
        } catch (e) {}
        doc.body.removeChild(ta);
    }

    /* ---------- 滚动显现 ---------- */
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!reduceMotion && 'IntersectionObserver' in window) {
        var targets = $$('.post-card, .about-card, .about-cta, .timeline-item, .author-card, .respond');
        targets.forEach(function (el, index) {
            el.classList.add('reveal');
            el.style.transitionDelay = Math.min(index % 4, 3) * 70 + 'ms';
        });

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });

        targets.forEach(function (el) {
            observer.observe(el);
        });
    }
})();
