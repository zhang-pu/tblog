<?php
/**
 * TBlog 密码重置工具（TBlog 专用版）
 * 放到网站根目录，访问 /reset.php 即可
 */
$msg = '';
$err = '';

// 读 config.php
$cfg = null;
foreach (['/config.php', '/include/config.php'] as $p) {
    $path = __DIR__ . $p;
    if (file_exists($path)) {
        $c = file_get_contents($path);
        if (preg_match("/DB_HOST['\"]?\s*,\s*['\"]([^'\"]+)/", $c, $m)) {
            $cfg = [
                'host'   => $m[1],
                'user'   => preg_match("/DB_USER['\"]?\s*,\s*['\"]([^'\"]*)/", $c, $m) ? $m[1] : '',
                'pass'   => preg_match("/DB_PASS['\"]?\s*,\s*['\"]([^'\"]*)/", $c, $m) ? $m[1] : '',
                'name'   => preg_match("/DB_NAME['\"]?\s*,\s*['\"]([^'\"]+)/", $c, $m) ? $m[1] : '',
                'port'   => preg_match("/DB_PORT['\"]?\s*,\s*(\d+)/", $c, $m) ? (int)$m[1] : 3306,
                'prefix' => preg_match("/DB_PREFIX['\"]?\s*,\s*['\"]([^'\"]*)/", $c, $m) ? $m[1] : '',
            ];
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_user = trim($_POST['admin_user'] ?? '');
    $new_pass   = trim($_POST['new_pass'] ?? '');

    if (!$admin_user || !$new_pass) {
        $err = '用户名和密码不能为空';
    } elseif (!$cfg) {
        $err = '未找到 config.php';
    } else {
        $mysqli = @new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], $cfg['port']);
        if ($mysqli->connect_error) {
            $err = '数据库连接失败：' . $mysqli->connect_error;
        } else {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $tbl_settings = $cfg['prefix'] . 'settings';

            // 更新 admin_user
            $stmt = $mysqli->prepare("INSERT INTO `$tbl_settings` (`key`, value) VALUES ('admin_user', ?)
                ON DUPLICATE KEY UPDATE value = VALUES(value)");
            $stmt->bind_param('s', $admin_user);
            $stmt->execute();

            // 更新 admin_hash
            $stmt2 = $mysqli->prepare("INSERT INTO `$tbl_settings` (`key`, value) VALUES ('admin_hash', ?)
                ON DUPLICATE KEY UPDATE value = VALUES(value)");
            $stmt2->bind_param('s', $hash);
            $stmt2->execute();

            if ($stmt->errno === 0 && $stmt2->errno === 0) {
                $msg = "密码重置成功！<br>用户名：<b>$admin_user</b><br>新密码：<b>$new_pass</b><br><br>用完请立即删除此文件！";
            } else {
                $err = '更新失败：' . $stmt2->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TBlog 重置密码</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,sans-serif;background:#0a0e1a;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{background:#1a2332;border:1px solid #2a3548;border-radius:12px;padding:36px;width:360px}
h1{font-size:20px;font-weight:600;margin-bottom:6px;text-align:center}
.sub{color:#64748b;font-size:13px;text-align:center;margin-bottom:24px}
.field{margin-bottom:14px}
.field label{display:block;font-size:12px;color:#94a3b8;margin-bottom:6px;font-weight:500}
.field input{width:100%;padding:11px 14px;background:#0f172a;border:1px solid #2a3548;border-radius:8px;color:#e2e8f0;font-size:14px;outline:none}
.field input:focus{border-color:#22c55e}
button{width:100%;padding:12px;background:#22c55e;color:#0a0e1a;font-weight:600;font-size:14px;border:none;border-radius:8px;cursor:pointer}
button:hover{background:#16a34a}
.alert{padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:18px;line-height:1.6}
.alert.ok{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#22c55e}
.alert.err{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#ef4444}
</style>
</head>
<body>
<form class="box" method="post">
  <h1>🔑 TBlog 重置密码</h1>
  <p class="sub">修改管理员账号密码</p>
  <?php if ($msg): ?><div class="alert ok"><?=$msg?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert err"><?=htmlspecialchars($err)?></div><?php endif; ?>
  <div class="field"><label>用户名</label><input type="text" name="admin_user" value="admin" required autofocus></div>
  <div class="field"><label>新密码</label><input type="text" name="new_pass" required></div>
  <button type="submit">重置密码</button>
</form>
</body>
</html>
