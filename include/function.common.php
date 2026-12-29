<?php
/**
 * Common Functions
 */

// v1.3.8: 版本号单一事实来源 —— 每次请求尽早加载 include/version.php
// （旧版 config.php 若还定义着 TBLOG_VERSION，升级器会自动清除）
if (defined('INCLUDE_PATH') && is_file(INCLUDE_PATH . 'version.php')) {
    require_once INCLUDE_PATH . 'version.php';
}

if (!function_exists("get_db")) {
    function get_db() {
        static $db = null;
        if ($db === null) {
            $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            if ($db->connect_error) {
                die('数据库连接失败: ' . $db->connect_error);
            }
            $db->set_charset('utf8mb4');
        }
        return $db;
    }
}

// FIX 2026-12-29: 统一启动 session。原源码只有 upload/logout/upgrade 三处调了
// session_start()，登录页与后台页面没有 → CSRF token 无法跨请求保持，
// 登录必报 "CSRF token mismatch"。（rengji.com 部署时踩到，v1.2.1~v1.3.7 均受影响）
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * v1.3.5 起 TBlog 完全免费，此函数仅为向后兼容旧模板而保留。
 * 旧模板里还在调用 is_licensed()，如果删掉会出现 undefined function 致命错误。
 * 始终返回 true，页面不再显示未授权徽章。
 */
if (!function_exists('is_licensed')) {
    function is_licensed() {
        return true;
    }
}

/**
 * 清理 URL 别名（slug）
 * - 去除首尾空白
 * - 把内部空白 / 连续特殊字符统一替换成单个 - （兼容老数据里带空格的别名）
 * - 保留中文、英文字母、数字、- 和 _
 * - 小写（仅 ASCII 部分）
 * 返回空字符串时调用方应 fallback 到 generate_slug(title)
 */
function sanitize_slug($slug) {
    $slug = (string)$slug;
    // 先把所有空白字符（含全角空格、Tab、换行）和 %20 / + 都转成普通空格
    $slug = str_replace(['%20', '+'], ' ', $slug);
    $slug = preg_replace('/\s/u', ' ', $slug);
    $slug = trim($slug);
    if ($slug === '') return '';
    // 把非「中文 / 字母 / 数字 / - / _」的连续字符压缩成单个 - （包括空格）
    $slug = preg_replace('/[^\x{4e00}-\x{9fa5}a-zA-Z0-9_-]+/u', '-', $slug);
    // 把多个连续的 - 压缩成一个
    $slug = preg_replace('/-+/u', '-', $slug);
    $slug = trim($slug, '-');
    // ASCII 部分小写
    $slug = preg_replace_callback('/[A-Z]+/', function($m) { return strtolower($m[0]); }, $slug);
    return $slug;
}

/**
 * 输出到 URL 路径段时做编码，保证空格 / 中文 / 特殊字符能正常传输
 * （对已经是合法 ASCII slug 的字符串没有副作用）
 */
function slug_url($slug) {
    return rawurlencode((string)$slug);
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * 前台内容不存在时统一跳转到首页（不展示 404 文案）
 * 用 302 临时跳转，避免搜索引擎把无效 URL 当成永久重定向。
 */
function redirect_home() {
    if (!headers_sent()) {
        header('Location: /', true, 302);
    } else {
        // 兜底：万一已经输出了内容，用 meta refresh + JS
        echo '<meta http-equiv="refresh" content="0;url=/">';
        echo '<script>location.replace("/");</script>';
    }
    exit;
}

function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * CSRF Protection
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_verify($method = 'POST') {
    if ($method === 'POST' || $method === 'BOTH') {
        // POST 表单 / X-CSRF-Token 请求头 / GET 查询参数（仅 BOTH 模式下才认可 GET token）
        $token = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? ($method === 'BOTH' ? ($_GET['csrf_token'] ?? '') : '');
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(403);
            echo 'CSRF token mismatch';
            exit;
        }
    }
}

/**
 * Authentication
 */
function get_admin_user() {
    return get_setting('admin_user', 'admin');
}

function get_admin_hash() {
    return get_setting('admin_hash', '');
}

function verify_admin_password($password) {
    $hash = get_admin_hash();
    if (empty($hash)) {
        // Fallback: no hash set yet, use legacy plain-text check
        // After first settings save this branch is never reached
        return false;
    }
    return password_verify($password, $hash);
}

function set_admin_password($password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    update_setting('admin_hash', $hash);
}

function auth_check() {
    if (empty($_SESSION['admin'])) {
        redirect('login.php');
    }
}

function auth_verify($username, $password) {
    if ($username !== get_admin_user()) {
        return false;
    }
    return verify_admin_password($password);
}

function get_setting($key, $default = '') {
    $db = get_db();
    $stmt = $db->prepare("SELECT value FROM settings WHERE `key` = ?");
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['value'];
    }
    return $default;
}

function update_setting($key, $value) {
    $db = get_db();
    $stmt = $db->prepare("INSERT INTO settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
    $stmt->bind_param('ss', $key, $value);
    return $stmt->execute();
}

function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    if ($diff < 60) return '刚刚';
    if ($diff < 3600) return floor($diff / 60) . '分钟前';
    if ($diff < 86400) return floor($diff / 3600) . '小时前';
    if ($diff < 2592000) return floor($diff / 86400) . '天前';
    return date('Y-m-d', $timestamp);
}

/**
 * HTML sanitizer - prevent XSS in rich-text content
 * Uses DOMDocument + whitelist approach (no external dependencies needed)
 */
function sanitize_html($html) {
    if (empty($html)) return '';

    // Step 1: Remove dangerous tags via regex pre-clean (before DOM parsing)
    $html = preg_replace('#<(script|style|iframe|object|embed|form|input|button|select|textarea)[^>]*>.*?</\1>#is', '', $html);

    // Step 2: Remove event-handler attributes (onclick, onerror, etc.)
    $html = preg_replace('/\s+on\w+\s*=\s*["\'][^"\']*["\']/i', '', $html);

    // Step 3: Use DOMDocument to normalize and re-serialize
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    // Wrap in a div so we can use loadHTML on fragment
    $dom->loadHTML('<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . "\n" . '<div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    // Whitelist of allowed tags and attributes
    $allowed_tags = [
        'h1','h2','h3','h4','h5','h6',
        'p','br','hr',
        'strong','b','em','i','u','s','del','sup','sub','mark',
        'blockquote','pre','code',
        'ul','ol','li',
        'a','img',
        'table','thead','tbody','tfoot','tr','th','td',
        'div','span','section','article','header','footer','aside',
    ];
    $allowed_attrs = [
        'href', 'src', 'alt', 'title', 'width', 'height',
        'class', 'id', 'style',
    ];

    $xpath = new DOMXPath($dom);
    $all = $xpath->query('//*');
    $remove = [];

    foreach ($all as $el) {
        $tag = strtolower($el->nodeName);
        if (!in_array($tag, $allowed_tags)) {
            // Replace tag with its children
            foreach ($el->childNodes as $child) {
                $el->parentNode->insertBefore($child->cloneNode(true), $el);
            }
            $remove[] = $el;
            continue;
        }
        // Filter attributes
        $bad = [];
        if ($el->attributes) {
            foreach ($el->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                if (!in_array($name, $allowed_attrs)) {
                    $bad[] = $attr;
                    continue;
                }
                // Sanitize URL attributes
                if (in_array($name, ['href', 'src'])) {
                    $val = $attr->nodeValue;
                    if (!preg_match('#^(https?://|mailto:|tel:|data:)#i', $val)) {
                        // Remove javascript: and other dangerous protocols
                        if (preg_match('#^javascript:#i', $val)) {
                            $bad[] = $attr;
                            continue;
                        }
                        // For src/href, if it doesn't match safe schemes, clear it
                        if (!preg_match('#^https?://|data:#i', $val)) {
                            $bad[] = $attr;
                        }
                    }
                }
            }
            foreach ($bad as $attr) {
                $el->removeAttributeNode($attr);
            }
        }
    }

    foreach ($remove as $el) {
        $el->parentNode->removeChild($el);
    }

    // Extract content from the wrapper div
    $out = '';
    foreach ($dom->getElementsByTagName('div')->item(0)->childNodes as $node) {
        $out .= $dom->saveHTML($node);
    }
    return trim($out);
}

/**
 * Rate limiting for comment submissions
 */
function rate_limit($key, $max_requests = 5, $window_seconds = 60) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $cache_file = '/tmp/rate_limit_' . md5($key . '_' . $ip) . '.json';
    $now = time();
    $data = [];
    if (file_exists($cache_file)) {
        $data = json_decode(file_get_contents($cache_file), true) ?: [];
    }
    $data = array_values(array_filter($data, function($ts) use ($now, $window_seconds) {
        return ($now - $ts) < $window_seconds;
    }));
    if (count($data) >= $max_requests) {
        return false;
    }
    $data[] = $now;
    @file_put_contents($cache_file, json_encode($data));
    return true;
}

/**
 * Auto-detect site URL from current request
 */
function get_site_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = $scheme . '://' . $host;
    $script = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    return rtrim($base . ($script === '/' || $script === '\\' ? '' : $script), '/');
}


