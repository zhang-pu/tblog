<?php
/**
 * Chirp Theme - Tag
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';

$base_url = '/';
$tag_name = $_GET['tag'] ?? '';

if (empty($tag_name)) {
    redirect_home();
}

$page_title = '#' . $tag_name;

// 通过标签查找文章
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '10'));

$all_posts = get_posts(1, 9999);
$posts = [];
$total = 0;
foreach ($all_posts as $post) {
    if (!empty($post['tags'])) {
        $tags = explode(',', $post['tags']);
        $tags = array_map('trim', $tags);
        if (in_array($tag_name, $tags)) {
            $posts[] = $post;
            $total++;
        }
    }
}

$total_pages = max(1, ceil($total / $per_page));
$offset = ($page - 1) * $per_page;
$page_posts = array_slice($posts, $offset, $per_page);

include __DIR__ . '/header.php';
?>

<div class="category-header">
    <div class="category-icon"><i class="fas fa-hashtag" style="color: #1DA1F2;"></i></div>
    <div class="category-info">
        <h2 class="category-name">#<?php echo e($tag_name); ?></h2>
        <span class="category-count"><?php echo $total; ?> 篇文章</span>
    </div>
</div>

<?php if (empty($page_posts)): ?>
<div class="empty-timeline">
    <p>该标签暂无文章</p>
</div>
<?php else: ?>
<div class="timeline-feed">
    <?php foreach ($page_posts as $post): ?>
    <article class="tweet-card">
        <div class="tweet-avatar">
            <div class="avatar-placeholder"><i class="fas fa-user"></i></div>
        </div>
        <div class="tweet-body">
            <div class="tweet-header">
                <span class="tweet-author"><?php echo e($post['category_name'] ?: get_setting('site_name', 'TBlog')); ?></span>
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
    <a href="?tag=<?php echo e($tag_name); ?>&page=<?php echo $page - 1; ?>" class="page-btn page-prev">← 上一页</a>
    <?php endif; ?>
    <div class="page-numbers">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?tag=<?php echo e($tag_name); ?>&page=<?php echo $i; ?>" class="page-num <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
    <?php if ($page < $total_pages): ?>
    <a href="?tag=<?php echo e($tag_name); ?>&page=<?php echo $page + 1; ?>" class="page-btn page-next">下一页 →</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
