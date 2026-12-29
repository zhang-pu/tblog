<?php
/**
 * Admin Dashboard
 */
require_once __DIR__ . '/../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';
require_once INCLUDE_PATH . 'function.comment.php';

auth_check();
$site_name = get_setting('site_name', 'ZhangPu Blog');

$total_posts = get_total_posts();
$categories = get_categories();
$total_comments = get_comment_count();
$recent_posts = get_posts(1, 5);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title>管理后台 - <?php echo e($site_name); ?></title>
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="logo">🌿 <?php echo e($site_name); ?></div>
            <nav>
                <a href="index.php" class="active">📊 概览</a>
                <a href="post.php">📝 文章管理</a>
                <a href="category.php">📁 分类管理</a>
                <a href="comment.php">💬 评论管理</a>
                <a href="settings.php">⚙️ 设置</a>
                <a href="themes.php">🎨 外观</a>
                <a href="logout.php">🚪 退出</a>
                <a href="../" target="_blank" rel="noopener">👁️ 查看博客 ↗</a>
</nav>
        </aside>
        <main class="content">
            <h1>管理后台</h1>
            
            <!-- 版本信息 + 在线升级提示（TBlog 1.1.1+） -->
            <div class="version-bar" id="versionBar">
                <span class="version-label">当前版本: <strong>v<?php echo e(TBLOG_VERSION); ?></strong> · 发布于 <?php echo e(TBLOG_RELEASE_DATE); ?></span>
                <span class="version-check" id="versionCheck">正在检查更新...</span>
            </div>
            
            <div class="update-banner" id="updateBanner" style="display:none;">
                <div class="update-content">
                    <div class="update-info">
                        <strong>🆕 发现新版本 v<span id="latestVersion"></span></strong>
                        <span class="update-date" id="latestDate"></span>
                    </div>
                    <div class="update-notes" id="latestNotes"></div>
                    <div class="update-actions">
                        <button type="button" class="btn btn-primary" id="upgradeBtn">⏫ 在线升级</button>
                        <button type="button" class="btn" id="dismissBtn">稍后</button>
                    </div>
                </div>
            </div>
            
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-icon">📝</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $total_posts; ?></div>
                        <div class="stat-label">文章总数</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📁</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo count($categories); ?></div>
                        <div class="stat-label">分类数量</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💬</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $total_comments; ?></div>
                        <div class="stat-label">评论总数</div>
                    </div>
                </div>
            </div>

            <h2>最新文章</h2>
            <div class="actions">
                <a href="post.php?new=1" class="btn btn-primary">写新文章</a>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>标题</th>
                        <th>分类</th>
                        <th>状态</th>
                        <th>发布时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_posts as $post): ?>
                    <tr>
                        <td><?php echo e($post['title']); ?></td>
                        <td><?php echo e($post['category_name']); ?></td>
                        <td><span class="badge badge-<?php echo $post['status'] === 'published' ? 'success' : 'draft'; ?>"><?php echo $post['status'] === 'published' ? '已发布' : '草稿'; ?></span></td>
                        <td><?php echo date('Y-m-d', strtotime($post['created_at'])); ?></td>
                        <td>
                            <a href="post.php?edit=<?php echo $post['id']; ?>" class="btn btn-sm">编辑</a>
                            <a href="../post/<?php echo slug_url($post['slug']); ?>" target="_blank" class="btn btn-sm btn-link">查看</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>
    
    <script>
    // 在线升级检查
    (function() {
        const bar = document.getElementById('versionCheck');
        const banner = document.getElementById('updateBanner');
        const latestVersionEl = document.getElementById('latestVersion');
        const latestDateEl = document.getElementById('latestDate');
        const latestNotesEl = document.getElementById('latestNotes');
        const upgradeBtn = document.getElementById('upgradeBtn');
        const dismissBtn = document.getElementById('dismissBtn');
        
        let updateInfo = null;
        
        // 检查更新（v1.3.8: 相对路径，支持子目录安装）
        fetch('upgrade.php?action=check')
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    bar.textContent = '⚠️ 检查更新失败: ' + (data.error || '未知错误');
                    bar.className = 'version-check error';
                    return;
                }
                if (data.has_update) {
                    bar.innerHTML = '<span class="badge badge-warning">新版本可用</span>';
                    latestVersionEl.textContent = data.latest_version;
                    latestDateEl.textContent = data.release_date || '';
                    latestNotesEl.textContent = data.release_notes || '';
                    updateInfo = data;
                    banner.style.display = 'block';
                } else {
                    bar.innerHTML = '<span class="badge badge-success">✓ 已是最新</span>';
                }
            })
            .catch(err => {
                bar.textContent = '⚠️ 检查更新失败';
                bar.className = 'version-check error';
            });
        
        // 升级按钮
        upgradeBtn.addEventListener('click', function() {
            if (!updateInfo) return;
            
            // v1.3.1: 不再检查 license，直接升级
            
            if (!confirm('确定升级到 v' + updateInfo.latest_version + ' 吗？\\n\\n升级前会自动备份当前版本。')) {
                return;
            }
            
            upgradeBtn.disabled = true;
            upgradeBtn.innerHTML = '⏳ 升级中...';
            
            fetch('upgrade.php?action=do', {
                method: 'POST',
                headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf-token]').content }
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        alert('✅ ' + data.message + '\\n\\n即将强制刷新页面...');
                        // 强制刷新（不用缓存）
                        window.location.href = window.location.href.split('?')[0] + '?_t=' + Date.now();
                    } else {
                        alert('❌ 升级失败: ' + data.error);
                        upgradeBtn.disabled = false;
                        upgradeBtn.innerHTML = '⏫ 在线升级';
                    }
                })
                .catch(err => {
                    alert('❌ 升级请求失败: ' + err.message);
                    upgradeBtn.disabled = false;
                    upgradeBtn.innerHTML = '⏫ 在线升级';
                });
        });
        
        dismissBtn.addEventListener('click', function() {
            banner.style.display = 'none';
        });
    })();
    </script>
</body>
</html>
