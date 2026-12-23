# 拾光笔记 · GitHub Pages 静态站

线上地址：<https://8sdghg4nzm-rgb.github.io/shiguang/>

## 这个仓库是什么

本仓库保存「拾光笔记」博客的源码，并通过 **GitHub Actions** 自动导出为纯静态页面，发布到 **GitHub Pages**。

博客本体是 [Typecho](https://typecho.org/) + [Cuckoo（MIKU-Cuckoo）主题](https://github.com/bhaoo/cuckoo)，与本地 `http://127.0.0.1:8080` 运行的站点是**同一套源码、同一份数据**：

```
site/                      Typecho 站点源码（主题：Cuckoo-Miku，数据：SQLite）
tools/export-static.mjs    静态导出脚本（启动 PHP 渲染页面 → 抓取 → 替换站点地址 → 生成 dist/）
.github/workflows/deploy.yml  GitHub Actions：导出并部署到 GitHub Pages
```

## 为什么这样部署

GH Pages 只能托管静态文件，而 Typecho 是 PHP 程序。为了**保持原博客的主题和背景完全不变**，这里没有换主题、没有重写页面：
Actions 在云端用 PHP 把站点按真实访问渲染一遍，再把生成的 HTML、CSS、JS、背景图原样上传。

- 主题（Cuckoo-Miku）、配色、背景图、随机封面、文章排版：与本地原站完全一致
- 站点地址自动替换为 `https://8sdghg4nzm-rgb.github.io/shiguang`
- 附加了两个小增强（只影响交互，不影响外观）：
  - 搜索框改为跳到站内静态搜索页 `search.html`（基于导出时生成的 `search-index.json`）
  - 评论提交改为友好提示（静态站没有 PHP 接口，已有评论内容照常展示）

## 如何更新内容

1. 本地正常写作：打开 `http://127.0.0.1:8080/admin/` 发布 / 修改文章，或调整主题设置；
2. 在本地工作区根目录执行一次同步脚本（会把 `site/` 同步到本仓库，并对数据库做脱敏：重置站点 secret、管理员密码改为随机值、清空评论 IP）；
3. 提交并推送到本仓库 `main` 分支 → GitHub Actions 自动重建并发布，约 1~2 分钟后线上生效。

也可以直接在 GitHub 网页上编辑本仓库内的文件后提交，同样会触发自动部署。

## 说明

- 本仓库是 **公开仓库**，`site/usr/blog.db` 为脱敏后的只读展示数据，**不包含真实登录凭据**；需要登录后台时请使用本地原站。
- 站内评论仅展示导出时的已有评论；留言请到 GitHub 仓库提 Issue。
- 如需绑定自定义域名：在本仓库 Settings → Pages → Custom domain 填写域名，并在域名解析中添加 CNAME 记录；同时给站点配置 HTTPS。
