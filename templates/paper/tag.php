<?php
/**
 * Paper Template - Tag Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.tag.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', '掌浦博客');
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

$categories = get_categories();

include __DIR__ . '/header.php';
?>

<div class="post-layout">
    <div class="cat-title-block">
        <h1>#<?= e($tag['name']) ?></h1>
        <p class="count">— 共 <?= $total_posts ?> 篇 —</p>
    </div>

    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <p>此标签下尚无文章</p>
        </div>
    <?php else: ?>
        <div class="letter-list">
            <?php foreach ($posts as $i => $post): ?>
            <article class="letter">
                <div class="letter-date">
                    <?= date('Y年n月j日', strtotime($post['created_at'])) ?>
                </div>
                <h2 class="letter-title">
                    <a href="/post/<?= slug_url($post['slug']) ?>"><?= e($post['title']) ?></a>
                </h2>
                <p class="letter-excerpt">
                    <?= e($post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 140)) ?>
                </p>
                <div class="letter-meta">
                    <?php if (!empty($post['category_name'])): ?>
                    <span><?= e($post['category_name']) ?></span>
                    <span class="dot">·</span>
                    <?php endif; ?>
                    <span>👁 <?= (int)$post['views'] ?> 阅</span>
                    <a href="/post/<?= slug_url($post['slug']) ?>" class="letter-more">展信 →</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <nav class="pagination-paper">
            <?php if ($page > 1): ?>
            <a href="?slug=<?= e($slug) ?>&page=<?= $page - 1 ?>" class="prev">← 上一页</a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
            <a href="?slug=<?= e($slug) ?>&page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <a href="?slug=<?= e($slug) ?>&page=<?= $page + 1 ?>" class="next">下一页 →</a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>