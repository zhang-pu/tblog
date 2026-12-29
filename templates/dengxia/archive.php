<?php
/**
 * Dengxia Template - Archive Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', '灯下');
$page_title = '归档';

$db = get_db();
$result = $db->query("SELECT id, title, slug, created_at FROM posts WHERE status = 'published' AND deleted_at IS NULL ORDER BY created_at DESC");
$all_posts = $result->fetch_all(MYSQLI_ASSOC);

$archives = [];
foreach ($all_posts as $post) {
    $year = date('Y', strtotime($post['created_at']));
    $month = date('n', strtotime($post['created_at']));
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

<div class="dx-cat-head">
    <h1>归档</h1>
    <p class="count">— 共 <?= count($all_posts) ?> 篇 —</p>
</div>

<div class="dx-archive">
    <?php foreach ($archives as $year => $months): ?>
    <div class="dx-archive-year">
        <div class="dx-year-label"><?= $year ?></div>
        <div class="dx-year-body">
            <?php foreach ($months as $month => $posts): ?>
            <div class="dx-archive-month">
                <div class="dx-month-label"><?= $month ?> 月</div>
                <ul>
                    <?php foreach ($posts as $post): ?>
                    <li>
                        <span class="dx-arc-date"><?= date('j日', strtotime($post['created_at'])) ?></span>
                        <a href="/post/<?= slug_url($post['slug']) ?>"><?= e($post['title']) ?></a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>