<?php
/**
 * URL Router (动态主题支持)
 */

function route_request($route) {
    $route = trim($route, '/');

    // 动态选择主题（来自 settings 表，fallback 到 flow）
    $current_theme = get_setting('template', 'flow');
    $theme_path = TEMPLATE_PATH . $current_theme . '/';
    if (!is_dir($theme_path)) {
        $current_theme = 'flow';
        $theme_path = TEMPLATE_PATH . $current_theme . '/';
    }

    if (empty($route) || $route === 'index.php') {
        include $theme_path . 'index.php';
        return;
    }

    // Admin routes
    if (strpos($route, 'admin/') === 0) {
        $admin_route = substr($route, 6);

        if (empty($admin_route) || $admin_route === 'index.php') {
            include ROOT_PATH . 'admin/index.php';
        } elseif ($admin_route === 'login') {
            include ROOT_PATH . 'admin/login.php';
        } elseif ($admin_route === 'logout') {
            include ROOT_PATH . 'admin/logout.php';
        } elseif ($admin_route === 'post') {
            include ROOT_PATH . 'admin/post.php';
        } elseif ($admin_route === 'category') {
            include ROOT_PATH . 'admin/category.php';
        } elseif ($admin_route === 'comment') {
            include ROOT_PATH . 'admin/comment.php';
        } elseif ($admin_route === 'settings') {
            include ROOT_PATH . 'admin/settings.php';
        } else {
            http_response_code(404);
            echo '管理员页面不存在';
        }
        return;
    }

    // Post routes
    if (strpos($route, 'post/') === 0) {
        $slug = rawurldecode(substr($route, 5));
        $_GET['slug'] = $slug;
        include $theme_path . 'post.php';
        return;
    }

    // Category routes
    if (strpos($route, 'category/') === 0) {
        $slug = rawurldecode(substr($route, 9));
        $_GET['slug'] = $slug;
        include $theme_path . 'category.php';
        return;
    }

    // Tag routes (v1.1.2+)
    if (strpos($route, 'tag/') === 0) {
        $slug = rawurldecode(substr($route, 4));
        $_GET['slug'] = $slug;
        include $theme_path . 'tag.php';
        return;
    }

    // Archive route
    if ($route === 'archive') {
        include $theme_path . 'archive.php';
        return;
    }

    // Check for static files
    if (file_exists(ROOT_PATH . $route)) {
        return false;
    }
    // 前台未知路径直接跳首页
    redirect_home();
    return true;
}