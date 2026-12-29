<?php
/**
 * Clay Template - Header
 *
 * TBlog 主题：clay
 * 设计 token：橘陶 clay #D97757 / 橄榄 olive / 雾蓝 sky / 燕麦 oat 背景
 * 报刊衬线大标题 + 低饱和 earth-tone 三件套
 */
$base_url = '/';
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', 'TBlog');
$site_description = get_setting('site_description', '一个简洁优雅的开源博客系统');
$categories = get_categories();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? e($page_title) . ' — ' : ''; ?><?php echo e($site_name); ?></title>
    <meta name="description" content="<?php echo e($site_description); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $base_url ?? ''; ?>static/css/style.css">
    <link rel="stylesheet" href="<?php echo $base_url ?? ''; ?>templates/clay/static/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?php echo $base_url ?? ''; ?>" class="logo">
                <span class="logo-mark">●</span>
                <span class="logo-text"><?php echo e($site_name); ?></span>
            </a>
            <nav class="main-nav">
                <a href="<?php echo $base_url ?? ''; ?>">首页</a>
                <?php foreach ($categories as $cat): ?>
                <a href="<?php echo ($base_url ?? '') . 'category/' . e($cat['slug']); ?>"><?php echo e($cat['name']); ?></a>
                <?php endforeach; ?>
                <a href="<?php echo ($base_url ?? '') . 'admin/'; ?>" class="admin-link">管理</a>
            </nav>
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="菜单">☰</button>
        </div>
    </header>
    <main class="main-content">
        <div class="container main-grid">
