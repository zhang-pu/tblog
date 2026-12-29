<?php
/**
 * ZhangPu Theme - Category Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', 'Zhang Pu');
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect_home();
}

$category = get_category_by_slug($slug);

if (!$category) {
    redirect_home();
}

$page_title = $category['name'];

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '10'));

$posts = get_posts($page, $per_page, $category['id']);
$total_posts = get_category_count($category['id']);
$total_pages = ceil($total_posts / $per_page);

$recent_posts = get_recent_posts(10);
$categories = get_categories();

include __DIR__ . '/header.php';
?>

<div class="zp-row">
    <div id="zp-primary" class="zp-col-8" role="main">
        <h2 class="zp-archive-title">分类: <?= e($category['name']) ?> — 共 <?= $total_posts ?> 篇</h2>

        <?php if (empty($posts)): ?>
            <article class="zp-post zp-empty"><div class="zp-post-content"><p>此分类下尚无文章。</p></div></article>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
            <article class="zp-post" itemscope itemtype="http://schema.org/BlogPosting">
                <h2 class="zp-post-title">
                    <a href="/post/<?= slug_url($post['slug']) ?>"><?= e($post['title']) ?></a>
                </h2>
                <ul class="zp-post-meta">
                    <li>作者: <a href="/" rel="author"><?= e($site_name) ?></a></li>
                    <li>时间: <time datetime="<?= date('c', strtotime($post['created_at'])) ?>"><?= date('F j, Y', strtotime($post['created_at'])) ?></time></li>
                    <li>分类: <a href="/category/<?= slug_url($post['category_slug']) ?>"><?= e($post['category_name']) ?></a></li>
                    <li><a href="/post/<?= slug_url($post['slug']) ?>#zp-comments">评论</a></li>
                </ul>
                <div class="zp-post-content">
                    <?= e(mb_substr(strip_tags($post['excerpt'] ?: $post['content']), 0, 220)) ?>
                    <?php if (mb_strlen(strip_tags($post['content'])) > 220): ?>…<?php endif; ?>
                </div>
                <p class="zp-read-more">
                    <a href="/post/<?= slug_url($post['slug']) ?>" class="zp-more-link">阅读全文 →</a>
                </p>
            </article>
            <?php endforeach; ?>

            <?php if ($total_pages > 1): ?>
            <nav class="zp-page-navigator" aria-label="分页">
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="zp-current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?slug=<?= e($slug) ?>&page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <aside id="zp-secondary" class="zp-col-4 zp-hidden-tb" role="complementary">
        <section class="zp-widget">
            <h3 class="zp-widget-title">最新文章</h3>
            <ul class="zp-widget-list">
                <?php foreach ($recent_posts as $rp): ?>
                    <li><a href="/post/<?= slug_url($rp['slug']) ?>"><?= e($rp['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <section class="zp-widget">
            <h3 class="zp-widget-title">分类</h3>
            <ul class="zp-widget-list">
                <?php foreach ($categories as $cat): ?>
                    <li class="<?= $cat['id'] == $category['id'] ? 'zp-current-cat' : '' ?>">
                        <a href="/category/<?= slug_url($cat['slug']) ?>"><?= e($cat['name']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </aside>
</div>

<?php include __DIR__ . '/footer.php'; ?>