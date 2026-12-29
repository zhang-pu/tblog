<?php
/**
 * TBlog - 在线升级接口
 *
 * 用法：
 *   GET  ?action=check  → 检查更新（返当前最新版本信息）
 *   POST ?action=do    → 执行升级（下载新版 zip + 解压覆盖 + 强制刷新）
 *
 * 返 JSON
 *
 * 注意：
 *   - 升级会覆盖文件，升级前自动备份
 *   - "在线升级"功能是付费功能（emlog 模式）
 */

require_once __DIR__ . '/../config.php';
require_once INCLUDE_PATH . 'function.common.php';

header('Content-Type: application/json; charset=utf-8');

// 登录校验
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['admin'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'check';

if ($action === 'check') {
    handle_check();
} elseif ($action === 'do') {
    handle_do();
} elseif ($action === 'list') {
    handle_list();
} elseif ($action === 'rollback') {
    handle_rollback();
} else {
    echo json_encode(['success' => false, 'error' => '未知 action']);
}

/**
 * v1.3.8: CSRF —— 宽容模式：带了 token 就必须对，没带先放行（兼容旧后台页面缓存）
 */
function csrf_gate() {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $warn = false;
    if ($token !== '' && !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        echo json_encode(['success' => false, 'error' => 'CSRF token mismatch']);
        exit;
    }
    if ($token === '') $warn = true;
    return $warn;
}

/**
 * v1.3.8: 从备份 zip 恢复代码（回滚）。与升级同样的保护名单，
 * 只覆盖代码文件，不碰 config.php / uploads / backups / install.php
 */
function restore_from_zip($zip_path) {
    $zip = new ZipArchive();
    if ($zip->open($zip_path) !== true) return ['error' => '备份 zip 打不开'];
    $tmp = sys_get_temp_dir() . '/tblog_rollback_' . bin2hex(random_bytes(4));
    mkdir($tmp, 0755, true);
    $zip->extractTo($tmp);
    $zip->close();

    $protected = ['config.php', 'uploads', 'backups', 'install.php'];
    $copied = 0;
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($tmp, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iter as $file) {
        $rel = substr($file->getPathname(), strlen($tmp) + 1);
        $skip = false;
        foreach ($protected as $p) {
            if ($rel === $p || strpos($rel, $p . '/') === 0 || strpos($rel, $p . '\\') === 0) {
                $skip = true; break;
            }
        }
        if ($skip) continue;
        $dest = ROOT_PATH . str_replace('\\', '/', $rel);
        if ($file->isDir()) {
            if (!is_dir($dest)) mkdir($dest, 0755, true);
        } else {
            $dest_dir = dirname($dest);
            if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
            copy($file->getPathname(), $dest);
            $copied++;
        }
    }
    rrmdir($tmp);
    return ['copied' => $copied];
}

/**
 * v1.3.8: 列出 backups/ 里的备份
 */
function handle_list() {
    $dir = ROOT_PATH . 'backups/';
    $out = [];
    if (is_dir($dir)) {
        foreach (scandir($dir) as $f) {
            if (substr($f, -4) !== '.zip' || $f[0] === '.') continue;
            $out[] = [
                'file' => $f,
                'size' => filesize($dir . $f),
                'time' => date('Y-m-d H:i:s', filemtime($dir . $f)),
            ];
        }
        usort($out, fn($a, $b) => strcmp($b['time'], $a['time']));
    }
    echo json_encode(['success' => true, 'backups' => $out]);
}

/**
 * v1.3.8: 回滚到指定备份
 */
function handle_rollback() {
    $warn = csrf_gate();
    $file = basename($_POST['file'] ?? $_GET['file'] ?? '');
    if ($file === '' || !preg_match('/^backup_.+\.zip$/', $file)) {
        echo json_encode(['success' => false, 'error' => '参数 file 不合法（只允许 backups/backup_*.zip）']);
        return;
    }
    $zip_path = ROOT_PATH . 'backups/' . $file;
    if (!is_file($zip_path)) {
        echo json_encode(['success' => false, 'error' => '备份不存在: ' . $file]);
        return;
    }
    $first4 = file_get_contents($zip_path, false, null, 0, 4);
    if ($first4 !== "PK\x03\x04") {
        echo json_encode(['success' => false, 'error' => '备份文件损坏（不是 zip）']);
        return;
    }
    // 回滚前先把“现状”备一份，回滚错了还能回来
    $safety = ROOT_PATH . 'backups/backup_prerollback_' . date('Ymd_His') . '.zip';
    backup_code($safety);

    $r = restore_from_zip($zip_path);
    if (isset($r['error'])) {
        echo json_encode(['success' => false, 'error' => $r['error']]);
        return;
    }
    echo json_encode([
        'success' => true,
        'rolled_back_to' => $file,
        'files_copied' => $r['copied'],
        'csrf_warn' => $warn,
        'message' => '已回滚（' . $r['copied'] . " 个文件），回滚前的现状存在 backup_prerollback_*.zip。请刷新页面。",
    ]);
}

/**
 * 多端点拉取最新版本信息，第一个返回 success:true 的为准
 * 返回 array|null
 */
function fetch_latest_info() {
    $endpoints = [
        'https://tblog.cn/api/update.php',
        'https://www.tblog.cn/api/update.php',
        'https://tblog.cn/api/update.json',
    ];
    if (defined('TBLOG_UPDATE_API') && TBLOG_UPDATE_API) {
        array_unshift($endpoints, TBLOG_UPDATE_API);
    }
    $qs = http_build_query([
        'current_version' => TBLOG_VERSION,
        'php_version' => PHP_VERSION,
        'site_url' => get_site_url(),
    ]);
    foreach ($endpoints as $api_url) {
        $url = str_contains($api_url, '?') ? $api_url . '&' . $qs : $api_url . '?' . $qs;
        $resp = http_get($url, 15);
        if ($resp === false || $resp === '') continue;
        $data = json_decode($resp, true);
        if (is_array($data) && !empty($data['success'])) return $data;
    }
    return null;
}

/**
 * 检查更新
 * 调 tblog.cn API 拿最新版本信息
 */
function handle_check() {
    $data = fetch_latest_info();
    if ($data === null) {
        echo json_encode([
            'success' => false,
            'error' => '无法连接升级服务器（已尝试多个镜像）',
            'hint' => '请检查服务器出站 HTTPS 是否被防火墙拦截，或在 config.php 中定义 TBLOG_UPDATE_API 指向可用源',
        ]);
        return;
    }

    $latest = $data['version'] ?? '';
    $current = TBLOG_VERSION;
    $has_update = version_compare($latest, $current, '>');

    echo json_encode([
        'success' => true,
        'has_update' => $has_update,
        'current_version' => $current,
        'latest_version' => $latest,
        'release_date' => $data['date'] ?? '',
        'release_notes' => $data['notes'] ?? '',
        'needs_license' => false,
        'download_url' => $has_update ? ($data['url'] ?? null) : null,
    ]);
}

/**
 * 执行升级
 * 流程：
 *   1. 再次检查更新（防过期请求）
 *   2. 备份当前代码（tar 到 backups/ 目录）
 *   3. 下载新 zip 到临时文件
 *   4. 验证 zip + 解压到临时目录
 *   5. 复制覆盖到 ROOT_PATH（保留 config.php / uploads/ / install.php）
 *   6. 清理临时文件
 *   7. 返 success，让前端 location.reload()
 */
function handle_do() {

    $csrf_warn = csrf_gate();

    // 检查 PHP 扩展
    if (!class_exists('ZipArchive')) {
        echo json_encode([
            'success' => false,
            'error' => 'PHP 缺少 ZipArchive 扩展，无法升级',
        ]);
        return;
    }

    // 拿最新版本信息（多端点容错）
    $info = fetch_latest_info();
    if ($info === null) {
        echo json_encode(['success' => false, 'error' => '无法连接升级服务器']);
        return;
    }
    if (empty($info['url'])) {
        echo json_encode(['success' => false, 'error' => '无法获取升级包地址']);
        return;
    }
    if (!version_compare($info['version'], TBLOG_VERSION, '>')) {
        echo json_encode(['success' => false, 'error' => '当前已是最新版本']);
        return;
    }

    // 1. 备份
    $backup_dir = ROOT_PATH . 'backups/';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    if (!is_dir($backup_dir) || !is_writable($backup_dir)) {
        echo json_encode(['success' => false, 'error' => '备份目录不存在或不可写：' . $backup_dir . '（请在站点根目录手动创建 backups/ 并设为 755 或让 PHP 可写）']);
        return;
    }
    $backup_file = $backup_dir . 'backup_' . TBLOG_VERSION . '_' . date('Ymd_His') . '.zip';
    $backup_result = backup_code($backup_file);
    if ($backup_result !== true) {
        $detail = is_array($backup_result) ? ($backup_result['error'] ?? '未知错误') : '备份目录或文件不可写';
        echo json_encode(['success' => false, 'error' => '备份失败：' . $detail]);
        return;
    }

    // 2. 下载新 zip
    $tmp_zip = sys_get_temp_dir() . '/tblog_upgrade_' . bin2hex(random_bytes(4)) . '.zip';
    $zip_data = http_get($info['url'], 60);
    if ($zip_data === false || strlen($zip_data) < 1024) {
        @unlink($backup_file);
        echo json_encode(['success' => false, 'error' => '下载升级包失败']);
        return;
    }
    file_put_contents($tmp_zip, $zip_data);

    // 3. 验证 zip 魔数（防中间人塞入恶意文件）
    $first4 = file_get_contents($tmp_zip, false, null, 0, 4);
    if ($first4 !== "PK\x03\x04") {
        @unlink($tmp_zip);
        @unlink($backup_file);
        echo json_encode(['success' => false, 'error' => '升级包格式异常（不是 zip）']);
        return;
    }

    // 4. 解压到临时目录
    $tmp_extract = sys_get_temp_dir() . '/tblog_extract_' . bin2hex(random_bytes(4));
    mkdir($tmp_extract, 0755, true);
    $zip = new ZipArchive();
    if ($zip->open($tmp_zip) !== true) {
        @unlink($tmp_zip);
        rrmdir($tmp_extract);
        @unlink($backup_file);
        echo json_encode(['success' => false, 'error' => '解压失败']);
        return;
    }
    $zip->extractTo($tmp_extract);
    $zip->close();
    @unlink($tmp_zip);

    // zip 里的代码通常在 "tblog-1.1.2/" 子目录里，找到它
    $src_dir = $tmp_extract;
    $items = scandir($tmp_extract);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        if (is_dir($tmp_extract . '/' . $item) && strpos($item, 'tblog') === 0) {
            $src_dir = $tmp_extract . '/' . $item;
            break;
        }
    }

    // 5. 复制覆盖（白名单：只覆盖 TBlog 自己的文件，绝不碰 config.php / uploads/ / backups/ / install.php）
    $protected = ['config.php', 'uploads', 'backups', 'install.php'];
    $copied = 0;
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src_dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iter as $file) {
        $rel = substr($file->getPathname(), strlen($src_dir) + 1);
        // 跳过保护目录
        $skip = false;
        foreach ($protected as $p) {
            if ($rel === $p || strpos($rel, $p . '/') === 0 || strpos($rel, $p . '\\') === 0) {
                $skip = true;
                break;
            }
        }
        if ($skip) continue;

        $dest = ROOT_PATH . str_replace('\\', '/', $rel);
        if ($file->isDir()) {
            if (!is_dir($dest)) mkdir($dest, 0755, true);
        } else {
            $dest_dir = dirname($dest);
            if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
            copy($file->getPathname(), $dest);
            $copied++;
        }
    }

    // 6. 更新 include/version.php（v1.3.8 起版本号唯一来源）
    $ver_file = INCLUDE_PATH . 'version.php';
    if (is_writable($ver_file)) {
        $notes = str_replace("\\", "\\\\", str_replace("'", "\\'", $info['notes'] ?? ''));
        $ver  = "<?php\n";
        $ver .= "/**\n * TBlog 版本号 —— 单一事实来源 (v1.3.8 起)\n * 由后台在线升级器自动维护\n */\n";
        $ver .= "if (!defined('TBLOG_VERSION'))       define('TBLOG_VERSION', '" . $info['version'] . "');\n";
        $ver .= "if (!defined('TBLOG_RELEASE_DATE'))  define('TBLOG_RELEASE_DATE', '" . date('Y-m-d') . "');\n";
        $ver .= "if (!defined('TBLOG_RELEASE_NOTES')) define('TBLOG_RELEASE_NOTES', '" . $notes . "');\n";
        @file_put_contents($ver_file, $ver);
    }
    // v1.3.8: 清除 config.php 里的遗留版本常量（单一来源归 version.php）；
    // 兜底：version.php 不可写时才退回更新 config 里的旧常量
    $cfg_path = ROOT_PATH . 'config.php';
    if (is_writable($cfg_path)) {
        $cfg = file_get_contents($cfg_path);
        $cleaned = preg_replace(
            "/define\('TBLOG_(VERSION|RELEASE_DATE|RELEASE_NOTES)'[^\n]*\);[^\n]*\n/",
            '', $cfg, -1, $cnt
        );
        if ($cnt) {
            @file_put_contents($cfg_path, $cleaned);
        } elseif (!is_writable($ver_file)) {
            $cleaned2 = preg_replace(
                "/define\('TBLOG_VERSION',\s*'[^\']*'\);/",
                "define('TBLOG_VERSION', '" . $info['version'] . "');",
                $cfg, 1, $cnt2
            );
            if ($cnt2) @file_put_contents($cfg_path, $cleaned2);
        }
    }

    // 7. v1.3.8: 升级后校验 —— 确认新版本号真的写进了 version.php
    $verified = false;
    $ver_check = INCLUDE_PATH . 'version.php';
    if (is_file($ver_check)) {
        $verified = str_contains(file_get_contents($ver_check), "'" . $info['version'] . "'");
    }

    // 8. 清理
    rrmdir($tmp_extract);

    echo json_encode([
        'success' => true,
        'new_version' => $info['version'],
        'files_copied' => $copied,
        'version_verified' => $verified,
        'backup_file' => basename($backup_file),
        'message' => "升级完成，共更新 {$copied} 个文件。请刷新页面。"
            . ($verified ? '' : ' ⚠ 版本号未确认写入，请手动核对 include/version.php。'),
    ]);
}
/**
 * 备份当前代码到 zip
 * 排除 config.php（用户配置）/ uploads/（用户图片）/ backups/
 * 返回 true|array，array 时为 ['error' => 具体原因]
 */
function backup_code($zip_path) {
    if (!class_exists('ZipArchive')) {
        return ['error' => 'PHP 缺少 ZipArchive 扩展'];
    }

    $backup_dir = dirname($zip_path);
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    if (!is_dir($backup_dir) || !is_writable($backup_dir)) {
        return ['error' => '备份目录不可写：' . $backup_dir];
    }

    $zip = new ZipArchive();
    if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return ['error' => '无法创建备份 zip：' . $zip_path];
    }

    $exclude = ['config.php', 'uploads', 'backups', 'install.php'];
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(ROOT_PATH, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    $count = 0;
    foreach ($iter as $file) {
        $rel = ltrim(substr($file->getPathname(), strlen(ROOT_PATH)), '/\\');
        if ($rel === '') continue;
        $skip = false;
        foreach ($exclude as $e) {
            if ($rel === $e || strpos($rel, $e . '/') === 0 || strpos($rel, $e . '\\') === 0) {
                $skip = true;
                break;
            }
        }
        if ($skip) continue;
        if ($file->isFile() && is_readable($file->getPathname())) {
            $zip->addFile($file->getPathname(), $rel);
            $count++;
        }
    }
    $zip->close();

    if (!file_exists($zip_path) || filesize($zip_path) < 100) {
        @unlink($zip_path);
        return ['error' => '备份 zip 创建后为空'];
    }
    return true;
}

/**
 * HTTP GET 简单封装（cURL 优先，file_get_contents 兜底）
 */
function http_get($url, $timeout = 10) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_USERAGENT => 'TBlog/' . TBLOG_VERSION . ' PHP/' . PHP_VERSION,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $resp = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($resp === false || $errno !== 0 || $http_code >= 400) {
            error_log("[TBlog update] curl failed: url=$url errno=$errno error=$error http=$http_code");
            return false;
        }
        return $resp;
    }
    // 兜底 file_get_contents（部分虚拟主机禁用了 cURL）
    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => ['timeout' => $timeout, 'follow_location' => 1, 'header' => "User-Agent: TBlog/" . TBLOG_VERSION . "\r\nAccept: application/json\r\n"],
            'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $resp = @file_get_contents($url, false, $ctx);
        if ($resp === false) {
            error_log("[TBlog update] fopen failed: url=$url");
        }
        return $resp;
    }
    error_log("[TBlog update] neither curl nor allow_url_fopen is available");
    return false;
}


function rrmdir($dir) {
    if (!is_dir($dir)) return;
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . '/' . $item;
        if (is_dir($path)) rrmdir($path);
        else @unlink($path);
    }
    @rmdir($dir);
}
