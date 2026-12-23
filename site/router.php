<?php
/**
 * PHP 内置服务器路由脚本（仅用于本地预览；正式上线请用 Nginx / Apache）
 *
 * 用法：php -S 127.0.0.1:8080 -t <站点目录> <站点目录>/router.php
 */

$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$path = __DIR__ . $uri;

// 1. 禁止直接访问数据库、SQL、日志、说明文档及隐藏文件
if (preg_match('#(^|/)\.|\.(db|sqlite|sql|log|md|ini)$#i', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    return true;
}

// 2. 真实存在的静态文件（CSS/JS/图片/上传文件等）直接交给内置服务器
if ($uri !== '/' && is_file($path)) {
    return false;
}

// 3. 目录请求（如 /admin/）交给内置服务器寻找其中的 index.php
if (is_dir($path) && is_file(rtrim($path, '/\\') . '/index.php')) {
    return false;
}

// 4. 其余请求全部交给 Typecho 前端控制器（实现伪静态）
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';

require __DIR__ . '/index.php';
return true;
