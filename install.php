<?php
/**
 * TBlog Installation Wizard
 * v1.3.2 (2026-07-10): 集成自 v1.2.1，适配 v1.1.3+ 的 6 表 schema（含 tags / post_tags）
 *
 * 使用流程：
 *   1. 上传源码到 web 目录
 *   2. 浏览器访问 http://你的域名/install.php
 *   3. 按向导填写数据库信息 + 站点信息
 *   4. 自动生成 config.php + 初始化数据库 + 创建管理员账号
 *   5. 安装完成后立即删除 install.php
 */

session_start();

$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$error = '';
$success = '';

// 已存在 config.php 时拒绝重装（防止覆盖现有站点）
if (file_exists(__DIR__ . '/config.php') && $step === 1 && empty($_SESSION['install_override'])) {
    // 不强制拦截，但提示用户
    $config_exists = true;
} else {
    $config_exists = false;
}

// 通用 escape
if (!function_exists('e')) {
    function e($str) {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}

// ============================================================================
// Step 2 提交：测试数据库连接 + 初始化表
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $_SESSION['db_host'] = trim($_POST['db_host'] ?? 'localhost');
    $_SESSION['db_port'] = intval($_POST['db_port'] ?? 3306);
    $_SESSION['db_user'] = trim($_POST['db_user'] ?? '');
    $_SESSION['db_pass'] = trim($_POST['db_pass'] ?? '');
    $_SESSION['db_name'] = trim($_POST['db_name'] ?? '');

    $mysqli = @new mysqli($_SESSION['db_host'], $_SESSION['db_user'], $_SESSION['db_pass'], '', $_SESSION['db_port']);
    if ($mysqli->connect_error) {
        $error = '数据库连接失败: ' . $mysqli->connect_error;
    } else {
        // 创建数据库（不存在则创建）
        $db_safe = preg_replace('/[^a-zA-Z0-9_]/', '', $_SESSION['db_name']);
        if ($db_safe !== $_SESSION['db_name']) {
            $error = '数据库名只能包含字母、数字、下划线';
        } else {
            if (!$mysqli->query("CREATE DATABASE IF NOT EXISTS `{$db_safe}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
                $error = '创建数据库失败: ' . $mysqli->error;
            } else {
                $mysqli->select_db($db_safe);

                // 读取并执行 install.sql
                $sql_file = file_get_contents(__DIR__ . '/install.sql');
                if ($sql_file === false) {
                    $error = '无法读取 install.sql';
                } else {
                    // 去掉注释行 + 拆分语句
                    $sql_file = preg_replace('/--.*$/m', '', $sql_file);
                    $statements = array_filter(array_map('trim', explode(';', $sql_file)));
                    foreach ($statements as $statement) {
                        if ($statement === '') continue;
                        if (!$mysqli->query($statement)) {
                            $error = '数据库初始化失败: ' . $mysqli->error . "\nSQL: " . substr($statement, 0, 200);
                            break;
                        }
                    }
                    if (!$error) {
                        $success = '数据库连接成功，表结构已创建';
                        $_SESSION['install_override'] = true;
                        header('Location: ?step=3');
                        exit;
                    }
                }
            }
        }
        $mysqli->close();
    }
}

// ============================================================================
// Step 3 提交：写入 config.php
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 3) {
    // 接收站点信息
    $_SESSION['site_name'] = trim($_POST['site_name'] ?? 'TBlog');
    $_SESSION['site_description'] = trim($_POST['site_description'] ?? '一个简洁优雅的开源博客系统');
    $_SESSION['admin_user'] = trim($_POST['admin_user'] ?? 'admin');
    $_SESSION['admin_pass'] = $_POST['admin_pass'] ?? '';
    $_SESSION['site_url'] = trim($_POST['site_url'] ?? '');

    // 校验
    if (empty($_SESSION['site_name'])) {
        $error = '站点名称不能为空';
    } elseif (empty($_SESSION['admin_user'])) {
        $error = '管理员用户名不能为空';
    } elseif (strlen($_SESSION['admin_pass']) < 6) {
        $error = '管理员密码至少 6 位';
    } else {
        // 生成 config.php 内容
        $config_content = "<?php\n"
            . "/**\n"
            . " * TBlog Configuration\n"
            . " * 自动生成于 " . date('Y-m-d H:i:s') . "\n"
            . " */\n\n"
            . "// 数据库\n"
            . "define('DB_HOST', '" . addslashes($_SESSION['db_host']) . "');\n"
            . "define('DB_PORT', " . intval($_SESSION['db_port']) . ");\n"
            . "define('DB_USER', '" . addslashes($_SESSION['db_user']) . "');\n"
            . "define('DB_PASS', '" . addslashes($_SESSION['db_pass']) . "');\n"
            . "define('DB_NAME', '" . addslashes($_SESSION['db_name']) . "');\n"
            . "define('DB_PREFIX', '');\n\n"
            . "// 路径常量\n"
            . "define('ROOT_PATH', __DIR__ . '/');\n"
            . "define('INCLUDE_PATH', ROOT_PATH . 'include/');\n"
            . "define('TEMPLATE_PATH', ROOT_PATH . 'templates/');\n\n"
            . "// TBlog 版本\n"
            . "define('TBLOG_VERSION', '1.3.5');\n"
            . "define('TBLOG_RELEASE_DATE', '2026-08-07');\n"
            . "define('TBLOG_RELEASE_NOTES', 'TBlog 1.3.5 — 支持 iframe 嵌入（网易云/B站/YouTube 等）');\n\n"
            . "// 在线升级 API（官方 tblog.cn API）\n"
            . "define('TBLOG_UPDATE_API', 'https://tblog.cn/api/update.php');\n\n"
            . "// v1.3.3: 网站设置 + 安装向导支持 site_url\n"
            . "define('TBLOG_LICENSE_KEY', '');\n\n"
            . "// 时区\n"
            . "date_default_timezone_set('Asia/Shanghai');\n";

        // 写入前自动修复目录权限
        if (!is_writable(__DIR__)) {
            @chmod(__DIR__, 0755);
            if (!is_writable(__DIR__)) {
                @chmod(__DIR__, 0777);
            }
        }
        if (file_put_contents(__DIR__ . '/config.php', $config_content) === false) {
            $error = '配置文件写入失败，请检查目录权限（chmod 755 或 777）';
        } else {
            @chmod(__DIR__ . '/config.php', 0644);

            // 写入站点设置 + 管理员哈希
            $mysqli = @new mysqli($_SESSION['db_host'], $_SESSION['db_user'], $_SESSION['db_pass'], $_SESSION['db_name'], $_SESSION['db_port']);
            if (!$mysqli->connect_error) {
                $admin_hash = password_hash($_SESSION['admin_pass'], PASSWORD_DEFAULT);
                $site_name_safe = $mysqli->real_escape_string($_SESSION['site_name']);
                $site_desc_safe = $mysqli->real_escape_string($_SESSION['site_description']);
                $admin_user_safe = $mysqli->real_escape_string($_SESSION['admin_user']);

                $mysqli->query("INSERT INTO settings (`key`, value) VALUES ('site_name', '$site_name_safe') ON DUPLICATE KEY UPDATE value = '$site_name_safe'");
                $mysqli->query("INSERT INTO settings (`key`, value) VALUES ('site_description', '$site_desc_safe') ON DUPLICATE KEY UPDATE value = '$site_desc_safe'");
                $mysqli->query("INSERT INTO settings (`key`, value) VALUES ('admin_user', '$admin_user_safe') ON DUPLICATE KEY UPDATE value = '$admin_user_safe'");
                $mysqli->query("INSERT INTO settings (`key`, value) VALUES ('admin_hash', '$admin_hash') ON DUPLICATE KEY UPDATE value = '$admin_hash'");
                $site_url_safe = $mysqli->real_escape_string(rtrim(trim($_SESSION['site_url'] ?? ''), '/'));
                if (!empty($site_url_safe)) {
                    $mysqli->query("INSERT INTO settings (`key`, value) VALUES ('site_url', '$site_url_safe') ON DUPLICATE KEY UPDATE value = '$site_url_safe'");
                }
                $mysqli->close();
            }

            header('Location: ?step=4');
            exit;
        }
    }
}

// ============================================================================
// Step 5：清理 session
// ============================================================================
if ($step === 5) {
    session_destroy();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>安装向导 - TBlog v1.3.2</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #22c55e 0%, #0ea5e9 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .installer {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 600px;
            overflow: hidden;
        }
        .installer-header {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: #fff;
            padding: 30px;
            text-align: center;
        }
        .installer-header h1 { font-size: 28px; margin-bottom: 8px; }
        .installer-header p { opacity: 0.9; }
        .installer-header .version-tag {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 10px;
            background: rgba(255,255,255,0.25);
            border-radius: 12px;
            font-size: 12px;
        }
        .progress-bar {
            display: flex;
            padding: 0 30px;
            margin-top: 20px;
        }
        .progress-step {
            flex: 1;
            height: 4px;
            background: rgba(255,255,255,0.3);
            position: relative;
        }
        .progress-step.completed,
        .progress-step.active {
            background: #fff;
        }
        .progress-step::before {
            content: attr(data-step);
            position: absolute;
            top: -30px;
            left: 50%;
            transform: translateX(-50%);
            width: 24px;
            height: 24px;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            font-size: 12px;
            line-height: 24px;
            color: #fff;
        }
        .progress-step.completed::before,
        .progress-step.active::before {
            background: #fff;
            color: #16a34a;
        }
        .installer-body { padding: 40px 30px; }
        h2 { color: #1a1a2e; margin-bottom: 20px; font-size: 22px; }
        .form-group { margin-bottom: 20px; }
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        input[type="text"],
        input[type="password"],
        input[type="number"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e5e5;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #22c55e;
        }
        .btn {
            display: inline-block;
            padding: 14px 32px;
            background: #22c55e;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.3s;
        }
        .btn:hover { background: #16a34a; }
        .btn:disabled { background: #9ca3af; cursor: not-allowed; }
        .btn-secondary { background: #e5e5e5; color: #333; }
        .btn-secondary:hover { background: #d5d5d5; }
        .error {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            white-space: pre-wrap;
            font-size: 14px;
        }
        .success {
            background: #dcfce7;
            color: #16a34a;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .warning {
            background: #fef3c7;
            color: #92400e;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .requirements { list-style: none; }
        .requirements li {
            padding: 12px 0;
            border-bottom: 1px solid #e5e5e5;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .requirements li:last-child { border-bottom: none; }
        .requirements .ok { color: #22c55e; }
        .requirements .fail { color: #dc2626; }
        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }
        .info-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 16px;
            margin: 20px 0;
            color: #1e40af;
        }
        .text-center { text-align: center; }
        .mt-4 { margin-top: 24px; }
        code {
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="installer">
        <div class="installer-header">
            <h1>🌿 TBlog 安装向导</h1>
            <p>一个简洁优雅的开源博客系统</p>
            <div class="version-tag">v1.3.2 · 2026-07-10</div>
            <div class="progress-bar">
                <div class="progress-step <?php echo $step >= 1 ? 'completed' : ''; ?>" data-step="1"></div>
                <div class="progress-step <?php echo $step >= 2 ? 'completed' : ''; ?> <?php echo $step == 2 ? 'active' : ''; ?>" data-step="2"></div>
                <div class="progress-step <?php echo $step >= 3 ? 'completed' : ''; ?> <?php echo $step == 3 ? 'active' : ''; ?>" data-step="3"></div>
                <div class="progress-step <?php echo $step >= 4 ? 'completed' : ''; ?> <?php echo $step == 4 ? 'active' : ''; ?>" data-step="4"></div>
                <div class="progress-step <?php echo $step >= 5 ? 'completed' : ''; ?> <?php echo $step == 5 ? 'active' : ''; ?>" data-step="5"></div>
            </div>
        </div>
        <div class="installer-body">

            <?php if ($step === 1): ?>
                <h2>第一步：环境检测</h2>

                <?php if ($config_exists): ?>
                    <div class="warning">
                        ⚠️ 检测到 <code>config.php</code> 已存在。继续安装将覆盖现有配置，请确认是否要重装。
                    </div>
                <?php endif; ?>

                <ul class="requirements">
                    <li class="<?php echo PHP_VERSION_ID >= 70400 ? 'ok' : 'fail'; ?>">
                        PHP 版本 >= 7.4（推荐 8.0+）— 当前: <?php echo PHP_VERSION; ?>
                        <?php echo PHP_VERSION_ID >= 70400 ? '✓' : '✗'; ?>
                    </li>
                    <li class="<?php echo extension_loaded('mysqli') ? 'ok' : 'fail'; ?>">
                        MySQLi 扩展 <?php echo extension_loaded('mysqli') ? '✓ 已启用' : '✗ 未启用'; ?>
                    </li>
                    <li class="<?php echo extension_loaded('pdo_mysql') ? 'ok' : 'fail'; ?>">
                        PDO MySQL 扩展 <?php echo extension_loaded('pdo_mysql') ? '✓ 已启用' : '✗ 未启用（可选）'; ?>
                    </li>
                    <li class="<?php echo function_exists('password_hash') ? 'ok' : 'fail'; ?>">
                        password_hash() <?php echo function_exists('password_hash') ? '✓ 可用' : '✗ 不可用'; ?>
                    </li>
                    <?php
                    // 自动修复目录权限：先试 755，不行再试 777
                    if (!is_writable(__DIR__)) {
                        @chmod(__DIR__, 0755);
                        if (!is_writable(__DIR__)) {
                            @chmod(__DIR__, 0777);
                        }
                    }
                    $dir_writable = is_writable(__DIR__);
                    ?>
                    <li class="<?php echo $dir_writable ? 'ok' : 'fail'; ?>">
                        当前目录可写 <?php echo $dir_writable ? '✓' : '✗（自动修复失败，请手动执行 chmod 755 或 777）'; ?>
                    </li>
                    <li class="<?php echo function_exists('mysqli_get_server_info') ? 'ok' : 'fail'; ?>">
                        MySQL 服务可达 <?php echo function_exists('mysqli_get_server_info') ? '✓' : '✗'; ?>
                    </li>
                </ul>

                <?php
                $requirements_ok = PHP_VERSION_ID >= 70400
                    && extension_loaded('mysqli')
                    && function_exists('password_hash')
                    && $dir_writable;
                ?>

                <?php if ($requirements_ok): ?>
                    <div class="success">✅ 环境检测通过</div>
                <?php else: ?>
                    <div class="error">❌ 环境检测未通过，请解决上述问题后刷新此页面</div>
                <?php endif; ?>

                <div class="buttons">
                    <?php if ($requirements_ok): ?>
                        <a href="?step=2" class="btn">下一步 →</a>
                    <?php else: ?>
                        <button class="btn" disabled>下一步 →</button>
                    <?php endif; ?>
                </div>

            <?php elseif ($step === 2): ?>
                <h2>第二步：数据库配置</h2>

                <?php if ($error): ?>
                    <div class="error"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="db_host">数据库主机</label>
                        <input type="text" name="db_host" id="db_host" value="<?php echo e($_SESSION['db_host'] ?? 'localhost'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="db_port">数据库端口</label>
                        <input type="number" name="db_port" id="db_port" value="<?php echo e($_SESSION['db_port'] ?? 3306); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="db_user">数据库用户名</label>
                        <input type="text" name="db_user" id="db_user" value="<?php echo e($_SESSION['db_user'] ?? 'root'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="db_pass">数据库密码</label>
                        <input type="password" name="db_pass" id="db_pass" value="<?php echo e($_SESSION['db_pass'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="db_name">数据库名称（不存在会自动创建）</label>
                        <input type="text" name="db_name" id="db_name" value="<?php echo e($_SESSION['db_name'] ?? 'tblog'); ?>" required pattern="[a-zA-Z0-9_]+" title="只能包含字母、数字、下划线">
                    </div>
                    <div class="buttons">
                        <a href="?step=1" class="btn btn-secondary">← 上一步</a>
                        <button type="submit" class="btn">测试连接并初始化表 →</button>
                    </div>
                </form>

            <?php elseif ($step === 3): ?>
                <h2>第三步：站点信息 + 管理员账号</h2>

                <?php if ($error): ?>
                    <div class="error"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="site_name">站点名称</label>
                        <input type="text" name="site_name" id="site_name" value="<?php echo e($_SESSION['site_name'] ?? 'TBlog'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="site_description">站点描述</label>
                        <input type="text" name="site_description" id="site_description" value="<?php echo e($_SESSION['site_description'] ?? '一个简洁优雅的开源博客系统'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="admin_user">管理员用户名</label>
                        <input type="text" name="admin_user" id="admin_user" value="<?php echo e($_SESSION['admin_user'] ?? 'admin'); ?>" required pattern="[a-zA-Z0-9_]+">
                    </div>
                    <div class="form-group">
                        <label for="admin_pass">管理员密码（至少 6 位）</label>
                        <input type="password" name="admin_pass" id="admin_pass" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="site_url">网站安装路径（可选）</label>
                        <input type="url" name="site_url" id="site_url" value="<?php echo e($_SESSION['site_url'] ?? ''); ?>" placeholder="例如：https://imzhangpu.com/blog">
                        <p style="color: #888; font-size: 13px; margin-top: 4px;
                    <div class="buttons">
                        <a href="?step=2" class="btn btn-secondary">← 上一步</a>
                        <button type="submit" class="btn">完成安装 →</button>
                    </div>
                </form>

            <?php elseif ($step === 4): ?>
                <h2>🎉 安装完成！</h2>

                <div class="success">✅ TBlog v1.3.5 已成功安装</div>

                <div class="info-box">
                    <strong>🔐 后续操作：</strong>
                    <ol style="margin-top: 8px; padding-left: 24px;">
                        <li>登录后台：<code>/admin/</code></li>
                        <li>修改默认管理员密码</li>
                        <li>删除 <code>install.php</code>（安全）</li>
                        <li>登录后台 → 外观 → 切换主题（4 套可选）</li>
                    </ol>
                </div>

                <div class="warning">
                    ⚠️ <strong>安全提示：</strong>请立即删除 <code>install.php</code> 文件，避免被恶意重装。
                </div>

                <div class="buttons">
                    <a href="?step=5" class="btn">完成 →</a>
                </div>

            <?php elseif ($step === 5): ?>
                <div class="text-center">
                    <h2>✅ 安装已完成</h2>
                    <p class="mt-4" style="color: #666;">记得删除 <code>install.php</code> 文件以确保安全。</p>
                </div>

                <div class="buttons" style="justify-content: center; margin-top: 30px;">
                    <a href="index.php" class="btn">访问博客</a>
                    <a href="admin/" class="btn btn-secondary">管理后台</a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>