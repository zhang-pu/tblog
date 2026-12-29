<?php
/**
 * Clay Template - Archive Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$base_url = '';
$page_title = '归档';

$db = get_db();
$result = $db->query("SELECT id, title, slug, created_at FROM posts WHERE status = 'published' AND deleted_at IS NULL ORDER BY created_at DESC");
$all_posts = $result->fetch_all(MYSQLI_ASSOC);

// Group by year and month
$archives = [];
foreach ($all_posts as $post) {
    $year = date('Y', strtotime($post['created_at']));
    $month = date('m', strtotime($post['created_at']));
    if (!isset($archives[$year])) {
        $archives[$year] = [];
    }
    if (!isset($archives[$year][$month])) {
        $archives[$year][$month] = [];
    }
    $archives[$year][$month][] = $post;
}

$recent_posts = get_recent_posts(5);
$categories = get_categories();

include __DIR__ . '/header.php';
?>

<section class="main-area">
    <h1 class="page-title">归档</h1>
    <p class="page-subtitle">共 <?php echo count($all_posts); ?> 篇文章</p>

    <div class="archive-list">
        <?php foreach ($archives as $year => $months): ?>
        <section class="archive-year">
            <h2 class="archive-year-title"><?php echo $year; ?></h2>
            <?php foreach ($months as $month => $posts): ?>
            <section class="archive-month">
                <h3 class="archive-month-title"><?php echo $month; ?> 月</h3>
                <ul>
                    <?php foreach ($posts as $p): ?>
                    <li>
                        <span class="archive-date"><?php echo date('m-d', strtotime($p['created_at'])); ?></span>
                        <a href="<?php echo $base_url; ?>post/<?php echo slug_url($p['slug']); ?>"><?php echo e($p['title']); ?></a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endforeach; ?>
        </section>
        <?php endforeach; ?>
    </div>
</section>

<aside class="sidebar-area">
    <div class="sidebar-widget">
        <h3>分类</h3>
        <ul class="category-list">
            <?php foreach ($categories as $cat): ?>
            <li>
                <a href="<?php echo $base_url; ?>category/<?php echo slug_url($cat['slug']); ?>">
                    <span class="cat-name"><?php echo e($cat['name']); ?></span>
                    <span class="cat-count"><?php echo get_category_count($cat['id']); ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="sidebar-widget">
        <h3>最新文章</h3>
        <ul class="recent-list">
            <?php foreach ($recent_posts as $recent): ?>
            <li><a href="<?php echo $base_url; ?>post/<?php echo slug_url($recent['slug']); ?>"><?php echo e($recent['title']); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>

<?php include __DIR__ . '/footer.php'; ?>
