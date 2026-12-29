<?php
/**
 * ZhangPu Theme - Site Header
 * 仿 zhangpu.cc Typecho 主题 566：蓝色 header + 衬线正文 + 极简排版
 */
$site_name = get_setting('site_name', 'Zhang Pu');
$currentPath = $_SERVER['REQUEST_URI'] ?? '';
$isHome = preg_match('#^/?(\?.*)?$#', $currentPath) || $currentPath === '/' || $currentPath === '';
$pageTitle = $pageTitle ?? $site_name;
$pageDesc = $pageDesc ?? '';

// 当前主题标识（用于导航高亮）
$cur_template = get_setting('template', 'zhangpu');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge, chrome=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <link rel="stylesheet" href="/templates/zhangpu/static/css/style.css">
    <link rel="alternate" type="application/rss+xml" title="<?= e($site_name) ?> &raquo; RSS" href="/feed/">
</head>
<body>

<header id="zp-header" class="clearfix">
    <div class="zp-container">
        <div class="zp-row">
            <div class="zp-site-name zp-col-8">
                <a id="zp-logo" href="/"><?= e($site_name) ?></a>
                <p class="zp-description"><?= e(get_setting('site_description', '')) ?></p>
            </div>
            <div class="zp-site-search zp-col-4 zp-hidden-tb">
                <form id="zp-search" method="get" action="/" role="search">
                    <input type="text" name="s" class="zp-text" placeholder="输入关键字搜索" value="<?= e($_GET['s'] ?? '') ?>">
                    <button type="submit" class="zp-submit">搜索</button>
                </form>
            </div>
        </div>
        <nav id="zp-nav-menu" class="clearfix" role="navigation">
            <a class="<?= $isHome ? 'current' : '' ?>" href="/">首页</a>
            <?php
            $nav_cats = get_categories();
            foreach ($nav_cats as $nc):
                $cls = (isset($_GET['slug']) && $_GET['slug'] === $nc['slug']) ? 'current' : '';
            ?>
                <a class="<?= $cls ?>" href="/category/<?= slug_url($nc['slug']) ?>"><?= e($nc['name']) ?></a>
            <?php endforeach; ?>
            <a href="/archive">归档</a>
            <a href="/admin/">管理</a>
        </nav>
    </div>
</header>

<div class="zp-container zp-main">