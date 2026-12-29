<?php
/**
 * Paper Template - Site Header
 * 横排信纸风：米黄底 + 衬线字体 + 横线条纹 + 朱砂印章
 */
$site_name = get_setting('site_name', '掌浦博客');
$currentPath = $_SERVER['REQUEST_URI'] ?? '';
$isHome = preg_match('#^/?$#', $currentPath) || $currentPath === '/';
$pageTitle = $pageTitle ?? $site_name;
$pageDesc = $pageDesc ?? '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <link rel="stylesheet" href="/templates/paper/static/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@400;500;700;900&family=Ma+Shan+Zheng&display=swap" rel="stylesheet">
</head>
<body>

<div class="paper-header">
    <a href="/" class="brand"><?= e($site_name) ?></a>
    <nav class="paper-nav">
        <a href="/" class="<?= $isHome ? 'active' : '' ?>">首页</a>
        <a href="/category/tech" class="<?= strpos($currentPath, '/category/tech') !== false ? 'active' : '' ?>">技术</a>
        <a href="/category/photo" class="<?= strpos($currentPath, '/category/photo') !== false ? 'active' : '' ?>">摄影</a>
        <a href="/category/life" class="<?= strpos($currentPath, '/category/life') !== false ? 'active' : '' ?>">生活</a>
        <a href="/admin/">管理</a>
    </nav>
</div>

<div class="paper-page">