<?php
/**
 * Chirp Theme - Header
 * Twitter/X 风格头部 + 左侧导航栏
 */
$base_url = '/';
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', 'TBlog');
$site_description = get_setting('site_description', '');
$categories = get_categories();

$current_uri = $_SERVER['REQUEST_URI'] ?? '/';
$current_page = trim(parse_url($current_uri, PHP_URL_PATH), '/');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? e($page_title) . ' — ' : ''; ?><?php echo e($site_name); ?></title>
    <meta name="description" content="<?php echo e($site_description); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $base_url ?? ''; ?>templates/chirp/static/css/style.css">
</head>
<body>
    <div class="app-wrapper">

        <!-- ===== 左侧导航栏 ===== -->
        <aside class="sidebar-left">
            <div class="sidebar-left-inner">
                <!-- Logo -->
                <a href="<?php echo $base_url ?? ''; ?>" class="logo-link" aria-label="首页">
                    <svg viewBox="0 0 24 24" class="logo-icon" width="32" height="32">
                        <path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                    </svg>
                </a>

                <!-- 主导航 -->
                <nav class="main-nav">
                    <a href="<?php echo $base_url ?? ''; ?>" class="nav-item <?php echo ($current_page === '' || $current_page === 'index.php') ? 'active' : ''; ?>">
                        <span class="nav-icon"><i class="fas fa-house"></i></span>
                        <span class="nav-label">首页</span>
                    </a>

                    <?php if ($categories): ?>
                    <?php foreach ($categories as $cat): ?>
                    <a href="<?php echo ($base_url ?? '') . 'category/' . e($cat['slug']); ?>" class="nav-item <?php echo strpos($current_page, 'category/' . $cat['slug']) === 0 ? 'active' : ''; ?>">
                        <span class="nav-icon"><i class="fas fa-hashtag"></i></span>
                        <span class="nav-label"><?php echo e($cat['name']); ?></span>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>

                    <a href="<?php echo ($base_url ?? '') . 'archive/'; ?>" class="nav-item <?php echo $current_page === 'archive' || $current_page === 'archive.php' ? 'active' : ''; ?>">
                        <span class="nav-icon"><i class="fas fa-calendar"></i></span>
                        <span class="nav-label">归档</span>
                    </a>

                    <a href="<?php echo ($base_url ?? '') . 'admin/'; ?>" class="nav-item">
                        <span class="nav-icon"><i class="fas fa-cog"></i></span>
                        <span class="nav-label">管理</span>
                    </a>
                </nav>

                <!-- 发帖按钮（实际是写文章入口） -->
                <a href="<?php echo ($base_url ?? '') . 'admin/post.php'; ?>" class="tweet-btn">
                    写文章
                </a>

                <!-- 用户信息 -->
                <div class="user-panel">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?php echo e($site_name); ?></div>
                        <div class="user-handle">@<?php echo e($site_name); ?></div>
                    </div>
                    <button class="theme-toggle" id="themeToggle" aria-label="切换主题">
                        <i class="fas fa-moon"></i>
                    </button>
                </div>
            </div>
        </aside>

        <!-- ===== 主内容区 ===== -->
        <main class="main-content">
            <div class="main-header">
                <h1 class="main-title"><?php echo isset($page_title) ? e($page_title) : '首页'; ?></h1>
            </div>
            <div class="main-timeline">
