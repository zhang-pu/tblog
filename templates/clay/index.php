<?php
/**
 * Clay Template - Home Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$base_url = '/';
$page_title = '首页';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '10'));

$posts = get_posts($page, $per_page);
$total_posts = get_total_posts();
$total_pages = ceil($total_posts / $per_page);

$recent_posts = get_recent_posts(10);
$categories = get_categories();

include __DIR__ . '/header.php';
?>

<section class="main-area">
    <?php if (empty($posts)): ?>
    <div class="empty-state">
        <p>暂无文章</p>
    </div>
    <?php else: ?>
    <?php foreach ($posts as $post): ?>
    <article class="post-card">
        <?php if (!empty($post['cover'])): ?>
        <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>" class="post-card-cover">
            <img src="<?php echo e($post['cover']); ?>" alt="<?php echo e($post['title']); ?>" loading="lazy">
        </a>
        <?php endif; ?>
        <div class="post-meta">
            <a href="<?php echo $base_url; ?>category/<?php echo slug_url($post['category_slug']); ?>" class="category-tag"><?php echo e($post['category_name']); ?></a>
            <span class="post-date"><?php echo date('Y-m-d', strtotime($post['created_at'])); ?></span>
            <span class="post-views"><?php echo $post['views']; ?> 次阅读</span>
        </div>
        <h2 class="post-title">
            <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>"><?php echo e($post['title']); ?></a>
        </h2>
        <?php if ($post['excerpt']): ?>
        <p class="post-excerpt"><?php echo e($post['excerpt']); ?></p>
        <?php endif; ?>
        <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>" class="read-more">阅读全文 →</a>
    </article>
    <?php endforeach; ?>

    <?php if ($total_pages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>" class="prev">← 上一页</a>
        <?php endif; ?>

        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
        <a href="?page=<?php echo $i; ?>" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>" class="next">下一页 →</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
</section>

<aside class="sidebar-area">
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
