<?php
/**
 * Dengxia Template - Tag Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.tag.php';

$site_name = get_setting('site_name', '灯下');
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect_home();
}

$tag_data = get_posts_by_tag($slug);
$tag = $tag_data['tag'];

if (!$tag) {
    redirect_home();
}

$page_title = '#' . $tag['name'];

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '10'));

$tag_data2 = get_posts_by_tag($slug, $page, $per_page);
$posts = $tag_data2['posts'];
$total_posts = $tag_data2['total'];
$total_pages = ceil($total_posts / $per_page);

include __DIR__ . '/header.php';
?>

<div class="dx-cat-head">
    <h1>#<?= e($tag['name']) ?></h1>
    <p class="count">— 共 <?= $total_posts ?> 篇 —</p>
</div>

<?php if (empty($posts)): ?>
    <div class="empty-state">
        <p>此处尚无文章</p>
    </div>
<?php else: ?>
    <div class="dx-list">
        <?php foreach ($posts as $post): ?>
        <article class="dx-item">
            <div class="dx-date">
                <span class="dx-date-y"><?= date('Y', strtotime($post['created_at'])) ?></span>
                <span class="dx-date-md"><?= date('n月j日', strtotime($post['created_at'])) ?></span>
            </div>
            <div class="dx-main">
                <h2 class="dx-title">
                    <a href="/post/<?= slug_url($post['slug']) ?>"><?= e($post['title']) ?></a>
                </h2>
                <p class="dx-excerpt">
                    <?= e($post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 140)) ?>
                </p>
                <div class="dx-meta">
                    <span>👁 <?= (int)$post['views'] ?></span>
                    <a href="/post/<?= slug_url($post['slug']) ?>" class="dx-more">读下去 →</a>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <?php if ($total_pages > 1): ?>
    <nav class="dx-pagination">
        <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>" class="prev">← 上一页</a>
        <?php endif; ?>

        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
        <a href="?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
        <a href="?page=<?= $page + 1 ?>" class="next">下一页 →</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>