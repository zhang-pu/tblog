<?php
/**
 * Paper Template - Archive Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', '掌浦博客');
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

include __DIR__ . '/header.php';
?>

<div class="archive-paper">
    <h1>📜 文章归档</h1>
    <p class="archive-stats">共 <?= count($all_posts) ?> 篇文章</p>

    <?php if (!empty($archives)): ?>
    <?php foreach ($archives as $year => $months): ?>
    <div class="archive-year">
        <h2 class="year-title"><?= $year ?> 年</h2>
        <?php foreach ($months as $month => $year_posts): ?>
        <div class="archive-month">
            <h3 class="month-title"><?= $month ?> 月</h3>
            <ul class="archive-list">
                <?php foreach ($year_posts as $post): ?>
                <li>
                    <span class="archive-date"><?= date('m-d', strtotime($post['created_at'])) ?></span>
                    <a href="/post/<?= slug_url($post['slug']) ?>" class="archive-title"><?= e($post['title']) ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php else: ?>
    <div class="empty-state">
        <p>暂无文章</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>