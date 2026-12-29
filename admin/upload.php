<?php
/**
 * TBlog - 图片上传接口
 *
 * 用法：
 *   POST multipart/form-data, field name="file"
 *
 * 返 JSON:
 *   成功: {"success": true, "url": "/uploads/2026/06/foo.jpg", "filename": "foo.jpg"}
 *   失败: {"success": false, "error": "错误信息"}
 *
 * 安全措施:
 *   - 必须登录（auth_check）
 *   - MIME 严格校验（finfo，不用 $_FILES['type']）
 *   - 文件大小限制（默认 5MB，可在 config.php 调 TBLOG_UPLOAD_MAX_SIZE）
 *   - 扩展名白名单 + 重命名（不可控字符全过滤）
 *   - 保存路径在 webroot 外 / 含 .htaccess 防 PHP 执行
 */
require_once __DIR__ . '/../config.php';
require_once INCLUDE_PATH . 'function.common.php';

header('Content-Type: application/json; charset=utf-8');

// 登录校验
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit;
}

// 只接受 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => '只接受 POST']);
    exit;
}

// 检查文件
if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    echo json_encode(['success' => false, 'error' => '未收到文件']);
    exit;
}

$file = $_FILES['file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE   => '文件超过 php.ini 限制',
        UPLOAD_ERR_FORM_SIZE  => '文件超过表单限制',
        UPLOAD_ERR_PARTIAL    => '文件只上传了一部分',
        UPLOAD_ERR_NO_FILE    => '没有文件被上传',
        UPLOAD_ERR_NO_TMP_DIR => '服务器临时目录缺失',
        UPLOAD_ERR_CANT_WRITE => '服务器写入失败',
        UPLOAD_ERR_EXTENSION  => 'PHP 扩展阻止了上传',
    ];
    $msg = $errors[$file['error']] ?? ('未知错误 #' . $file['error']);
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

// 1. 验证文件大小
$max_size = defined('TBLOG_UPLOAD_MAX_SIZE') ? TBLOG_UPLOAD_MAX_SIZE : 5 * 1024 * 1024;
if ($file['size'] > $max_size) {
    $max_mb = round($max_size / 1024 / 1024, 1);
    echo json_encode(['success' => false, 'error' => "文件超过 {$max_mb}MB 限制"]);
    exit;
}

// 2. 验证 MIME（用 finfo 不用客户端传的 type）
$allowed_mime = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
    'image/svg+xml' => 'svg',
];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
if (!$finfo) {
    echo json_encode(['success' => false, 'error' => '服务器不支持 MIME 检测']);
    exit;
}
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!isset($allowed_mime[$mime])) {
    echo json_encode(['success' => false, 'error' => '不支持的图片格式（仅 JPG/PNG/GIF/WebP/SVG）']);
    exit;
}
$ext = $allowed_mime[$mime];

// 3. SVG 额外检查（SVG 可包含 JS，是常见木马载体）
if ($mime === 'image/svg+xml') {
    $content = file_get_contents($file['tmp_name']);
    if (preg_match('/<script|on\w+\s*=|javascript:/i', $content)) {
        echo json_encode(['success' => false, 'error' => 'SVG 文件包含脚本，已拒绝']);
        exit;
    }
}

// 4. 生成安全文件名（避免目录穿越 + 避免覆盖）
$safe_name = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

// 5. 按年月分目录（避免单目录文件过多）
$subdir = date('Y/m');
$upload_dir = ROOT_PATH . 'uploads/' . $subdir;
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
        echo json_encode(['success' => false, 'error' => '无法创建上传目录']);
        exit;
    }
}

$upload_path = $upload_dir . '/' . $safe_name;

// 6. 移动文件
if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
    echo json_encode(['success' => false, 'error' => '文件保存失败（权限？）']);
    exit;
}

// 7. 设置权限
@chmod($upload_path, 0644);

// 8. 返 URL（不带域名，浏览器自动补当前域名）
$url = '/uploads/' . $subdir . '/' . $safe_name;
echo json_encode([
    'success' => true,
    'url' => $url,
    'filename' => $safe_name,
    'size' => $file['size'],
    'mime' => $mime,
]);
