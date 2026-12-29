<?php
/**
 * TBlog 主题管理 (v1.3.0)
 * 模板列表 + 预览图 + 一键切换
 */
require_once __DIR__ . '/../config.php';
require_once INCLUDE_PATH . 'function.common.php';

auth_check();

$message = '';

// 处理切换
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['template'])) {
    csrf_verify();
    $new_template = $_POST['template'];
    // 安全：只允许字母数字下划线
    if (preg_match('/^[a-z0-9_]+$/', $new_template)) {
        $theme_path = ROOT_PATH . 'templates/' . $new_template . '/';
        if (is_dir($theme_path)) {
            update_setting('template', $new_template);
            $message = '<div class="success">✅ 已切换到 <strong>' . e($new_template) . '</strong> 主题</div>';
        } else {
            $message = '<div class="error">❌ 主题目录不存在: ' . e($new_template) . '</div>';
        }
    } else {
        $message = '<div class="error">❌ 主题名非法</div>';
    }
}

$current_template = get_setting('template', 'flow');

// 主题元数据（手动维护：name / description / icon / version）
$themes_meta = [
    'flow' => [
        'name' => 'Flow',
        'description' => '简洁浅色瀑布流 · 适合长文阅读',
        'icon' => '🌊',
        'author' => 'TBlog',
        'version' => '1.0',
    ],
    'magine' => [
        'name' => 'Magine',
        'description' => '深色报刊风 · 适合技术博客',
        'icon' => '🌙',
        'author' => 'TBlog',
        'version' => '1.0',
    ],
    'clay' => [
        'name' => 'Clay',
        'description' => '橘陶报刊风 · 衬线大字标题 + earth-tone 配色',
        'icon' => '🎨',
        'author' => 'ZhangPu',
        'version' => '1.0',
    ],
    'paper' => [
        'name' => 'Paper',
        'description' => '横排信纸风 · 米黄底色 + 衬线字体 + 朱砂印章',
        'icon' => '📜',
        'author' => 'ZhangPu',
        'version' => '1.0',
    ],
    'cuihua' => [
        'name' => 'Cuihua',
        'description' => '仿崔话记风格 · 霞鹜文楷字体 · 虚线分隔文章列表',
        'icon' => '🐱',
        'author' => 'ZhangPu',
        'version' => '1.0',
    ],
    'zhangpu' => [
        'name' => 'ZhangPu',
        'description' => '仿 zhangpu.cc 极简风 · 蓝色 header + 衬线正文 + aliceblue 卡片',
        'icon' => '🟦',
        'author' => 'ZhangPu',
        'version' => '1.0',
    ],
    'dengxia' => [
        'name' => 'Dengxia',
        'description' => '深色夜读风 · 墨青底 + 暖白字 + 灯笼橙 + 动态分类导航 + 阅读进度条',
        'icon' => '🏮',
        'author' => 'ZhangPu',
        'version' => '1.0',
    ],
];

// 扫描 themes 目录真实存在的主题
$themes_dir = ROOT_PATH . 'templates/';
$available = [];
if (is_dir($themes_dir)) {
    foreach (scandir($themes_dir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        if (is_dir($themes_dir . $entry) && isset($themes_meta[$entry])) {
            $available[$entry] = $themes_meta[$entry];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>外观主题 - <?php echo e(get_setting("site_name", "ZhangPu Blog")); ?></title>
    <link rel="stylesheet" href="assets/admin.css">
    <style>
        .theme-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .theme-card {
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
        }
        .theme-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }
        .theme-card.active {
            border-color: #22c55e;
            box-shadow: 0 0 0 3px rgba(34,197,94,0.15);
        }
        .theme-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
            object-position: top;
            border-bottom: 1px solid #e5e7eb;
            background: #f5f7fa;
            display: block;
        }
        .theme-info {
            padding: 16px;
        }
        .theme-info h3 {
            margin: 0 0 6px;
            font-size: 18px;
            color: #1a1a2e;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .theme-info p {
            margin: 0 0 12px;
            color: #6b7280;
            font-size: 13px;
            line-height: 1.5;
            min-height: 40px;
        }
        .theme-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #9ca3af;
            margin-bottom: 12px;
        }
        .theme-badge {
            display: inline-block;
            padding: 3px 8px;
            background: #22c55e;
            color: #fff;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .theme-actions {
            display: flex;
            gap: 8px;
        }
        .theme-actions .btn {
            flex: 1;
            padding: 8px 12px;
            font-size: 13px;
        }
        .btn-preview {
            background: #f5f7fa;
            color: #374151;
            border: 1px solid #e5e7eb;
            cursor: pointer;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        .btn-preview:hover {
            background: #e5e7eb;
        }
        .btn-activate {
            background: #22c55e;
            color: #fff;
            border: none;
            cursor: pointer;
            border-radius: 6px;
            font-weight: 600;
        }
        .btn-activate:hover {
            background: #16a34a;
        }
        .btn-activate:disabled {
            background: #d1d5db;
            cursor: not-allowed;
        }
        .theme-card.active .btn-activate {
            background: #d1d5db;
            cursor: default;
        }
        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
        }
        .btn-view-blog {
            padding: 8px 14px;
            background: #22c55e;
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }
        .btn-view-blog:hover { background: #16a34a; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="logo">🌿 <?php echo e(get_setting("site_name", "ZhangPu Blog")); ?></div>
            <nav>
                <a href="index.php">📊 概览</a>
                <a href="post.php">📝 文章管理</a>
                <a href="category.php">📁 分类管理</a>
                <a href="comment.php">💬 评论管理</a>
                <a href="settings.php">⚙️ 设置</a>
                <a href="themes.php" class="active">🎨 外观</a>
                <a href="logout.php">🚪 退出</a>
            </nav>
        </aside>
        <main class="content">
            <div class="navbar-actions">
                <h1 style="margin:0; flex:1;">🎨 外观主题</h1>
                <a href="../" target="_blank" rel="noopener" class="btn-view-blog">👁️ 查看博客 ↗</a>
            </div>

            <?php echo $message; ?>

            <p style="color:#6b7280; margin-bottom:8px;">
                当前主题: <strong style="color:#22c55e;"><?php echo e($current_template); ?></strong>
                （共 <?php echo count($available); ?> 个主题）
            </p>

            <div class="theme-grid">
                <?php foreach ($available as $slug => $meta): ?>
                    <?php $is_active = ($slug === $current_template); ?>
                    <div class="theme-card <?php echo $is_active ? 'active' : ''; ?>">
                        <img class="theme-preview"
                             src="assets/themes/<?php echo e($slug); ?>.jpg"
                             onerror="this.onerror=null;this.src='assets/themes/<?php echo e($slug); ?>.svg'"
                             alt="<?php echo e($meta['name']); ?> 预览"
                             onerror="this.style.display='none'; this.parentNode.innerHTML='◀ ' + '<?php echo e($meta["name"]); ?>' + ' 预览图'; this.parentNode.style.cssText='display:flex;align-items:center;justify-content:center;height:200px;background:#f5f7fa;font-size:16px;color:#6b7280;'">
                        <div class="theme-info">
                            <h3>
                                <?php echo $meta['icon']; ?>
                                <?php echo e($meta['name']); ?>
                                <?php if ($is_active): ?>
                                    <span class="theme-badge">当前</span>
                                <?php endif; ?>
                            </h3>
                            <p><?php echo e($meta['description']); ?></p>
                            <div class="theme-meta">
                                <span>v<?php echo e($meta['version']); ?></span>
                                <span>by <?php echo e($meta['author']); ?></span>
                            </div>
                            <div class="theme-actions">
                                <a href="../?preview=<?php echo e($slug); ?>"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn-preview">👁 预览</a>
                                <form method="POST" style="flex:1; margin:0;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="template" value="<?php echo e($slug); ?>">
                                    <button type="submit"
                                            class="btn-activate"
                                            <?php echo $is_active ? 'disabled' : ''; ?>>
                                        <?php echo $is_active ? '✓ 已启用' : '启用'; ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>
</html>