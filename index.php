<?php
/**
 * ZhangPu Blog - Main Entry Point
 * v1.3.2 (2026-07-10): 未安装时自动跳转 install.php
 */

// 未安装时自动跳转安装向导
if (!file_exists(__DIR__ . '/config.php')) {
    header('Location: install.php');
    exit;
}

// Load configuration
require_once __DIR__ . '/config.php';

// Load functions
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'router.php';

// 解析 route：优先 ?route=，fallback 到 REQUEST_URI 路径
$route = '';
if (isset($_GET['route']) && $_GET['route'] !== '') {
    $route = $_GET['route'];
} else {
    // 从 REQUEST_URI 解析：去掉 query string 和脚本名
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    // 去掉 index.php 前缀
    if (basename($script_name) === 'index.php') {
        $base = rtrim(dirname($script_name), '/');
        if ($base !== '' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
    }
    $route = trim($uri, '/');
    // 兼容静态资源：如果是 .css / .js / 图片等，直接返回 false 让 nginx 处理
    // 注意：不拦截 index.php，否则访问 /index.php 会返回空白
    if (preg_match('/\.(css|js|jpg|jpeg|png|gif|webp|svg|ico|woff2?|ttf|map)$/i', $route)) {
        return false;
    }
}

$route = trim($route, '/');

// Route the request
route_request($route);
