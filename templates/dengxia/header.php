<?php
/**
 * Dengxia Template - Site Header
 * 深色夜读风：墨青底 + 暖白字 + 灯笼橙；分类导航动态生成
 */
$site_name = get_setting('site_name', '灯下');
$currentPath = $_SERVER['REQUEST_URI'] ?? '';
$isHome = preg_match('#^/?$#', $currentPath) || $currentPath === '/';
$pageTitle = $pageTitle ?? $site_name;
$pageDesc = $pageDesc ?? '';
$dengxia_cats = function_exists('get_categories') ? get_categories() : [];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <link rel="stylesheet" href="/templates/dengxia/static/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@400;500;700;900&display=swap" rel="stylesheet">
</head>
<body>

<div class="dx-header">
    <a href="/" class="brand"><span class="brand-lamp">🏮</span><?= e($site_name) ?></a>
    <nav class="dx-nav">
        <a href="/" class="<?= $isHome ? 'active' : '' ?>">夜读</a>
        <?php foreach ($dengxia_cats as $dc): ?>
        <a href="/category/<?= slug_url($dc['slug']) ?>"
           class="<?= strpos($currentPath, '/category/' . $dc['slug']) === 0 ? 'active' : '' ?>"><?= e($dc['name']) ?></a>
        <?php endforeach; ?>
        <a href="/archive" class="<?= $currentPath === '/archive' ? 'active' : '' ?>">归档</a>
        <a href="/admin/">管理</a>
    </nav>
</div>

<div class="dx-page">