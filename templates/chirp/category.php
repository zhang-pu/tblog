<?php
/**
 * Chirp Theme - Category
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$base_url = '/';
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect_home();
}

$categories = get_categories();
$category = null;
foreach ($categories as $cat) {
    if ($cat['slug'] === $slug) {
        $category = $cat;
        break;
    }
}

if (!$category) {
    redirect_home();
}

$page_title = $category['name'];

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '10'));

$posts = get_posts($page, $per_page, $category['id']);
$total_posts = get_category_count($category['id']);
$total_pages = ceil($total_posts / $per_page);

include __DIR__ . '/header.php';
?>

<div class="category-header">
    <div class="category-icon"><i class="fas fa-hashtag"></i></div>
    <div class="category-info">
        <h2 class="category-name"><?php echo e($category['name']); ?></h2>
        <span class="category-count"><?php echo $total_posts; ?> 篇文章</span>
    </div>
</div>

<?php if (empty($posts)): ?>
<div class="empty-timeline">
    <p>该分类暂无文章</p>
</div>
<?php else: ?>
<div class="timeline-feed">
    <?php foreach ($posts as $post): ?>
    <article class="tweet-card">
        <div class="tweet-avatar">
            <div class="avatar-placeholder"><i class="fas fa-user"></i></div>
        </div>
        <div class="tweet-body">
            <div class="tweet-header">
                <span class="tweet-author"><?php echo e($category['name']); ?></span>
                <span class="tweet-handle">@<?php echo e(get_setting('site_name', 'blog')); ?></span>
                <span class="tweet-dot">·</span>
                <span class="tweet-time"><?php echo date('m-d', strtotime($post['created_at'])); ?></span>
            </div>
            <h2 class="tweet-title">
                <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>"><?php echo e($post['title']); ?></a>
            </h2>
            <?php if ($post['excerpt']): ?>
            <p class="tweet-text"><?php echo e($post['excerpt']); ?></p>
            <?php endif; ?>
            <div class="tweet-actions">
                <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>" class="tweet-action"><i class="far fa-comment"></i></a>
                <a href="#" class="tweet-action" onclick="return false;"><i class="fas fa-retweet"></i></a>
                <a href="#" class="tweet-action" onclick="return false;"><i class="far fa-heart"></i></a>
                <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>" class="tweet-action"><i class="far fa-eye"></i> <?php echo $post['views']; ?></a>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>

<?php if ($total_pages > 1): ?>
<nav class="pagination">
    <?php if ($page > 1): ?>
    <a href="?page=<?php echo $page - 1; ?>" class="page-btn page-prev">← 上一页</a>
    <?php endif; ?>
    <div class="page-numbers">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>" class="page-num <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
    <?php if ($page < $total_pages): ?>
    <a href="?page=<?php echo $page + 1; ?>" class="page-btn page-next">下一页 →</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
