<?php
/**
 * Chirp Theme - Home Page (Timeline)
 * Twitter/X 风格首页时间线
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

include __DIR__ . '/header.php';
?>

<?php if (empty($posts)): ?>
<div class="empty-timeline">
    <div class="empty-icon"><i class="far fa-frown"></i></div>
    <p class="empty-text">暂无文章</p>
    <p class="empty-hint">当有新文章发布时，会显示在这里</p>
</div>
<?php else: ?>
<div class="timeline-feed">
    <?php foreach ($posts as $post): ?>
    <article class="tweet-card">
        <div class="tweet-avatar">
            <div class="avatar-placeholder">
                <i class="fas fa-user"></i>
            </div>
        </div>
        <div class="tweet-body">
            <div class="tweet-header">
                <span class="tweet-author"><?php echo e($post['category_name'] ?: get_setting('site_name', 'TBlog')); ?></span>
                <span class="tweet-handle">@<?php echo e(get_setting('site_name', 'blog')); ?></span>
                <span class="tweet-dot">·</span>
                <span class="tweet-time"><?php echo time_ago($post['created_at']); ?></span>
            </div>

            <h2 class="tweet-title">
                <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>">
                    <?php echo e($post['title']); ?>
                </a>
            </h2>

            <?php if ($post['excerpt']): ?>
            <p class="tweet-text"><?php echo e($post['excerpt']); ?></p>
            <?php endif; ?>

            <?php if (!empty($post['cover'])): ?>
            <div class="tweet-media">
                <img src="<?php echo e($post['cover']); ?>" alt="<?php echo e($post['title']); ?>" loading="lazy">
            </div>
            <?php endif; ?>

            <div class="tweet-actions">
                <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>" class="tweet-action" title="评论">
                    <i class="far fa-comment"></i>
                    <span><?php echo isset($post['comment_count']) ? $post['comment_count'] : '0'; ?></span>
                </a>
                <a href="#" class="tweet-action" title="转发" onclick="return false;">
                    <i class="fas fa-retweet"></i>
                    <span><?php echo rand(0, 5); ?></span>
                </a>
                <a href="#" class="tweet-action tweet-action-like" title="喜欢" onclick="return false;">
                    <i class="far fa-heart"></i>
                    <span><?php echo rand(0, 10); ?></span>
                </a>
                <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>" class="tweet-action" title="阅读">
                    <i class="far fa-eye"></i>
                    <span><?php echo $post['views']; ?></span>
                </a>
                <a href="#" class="tweet-action tweet-action-share" title="分享" onclick="return false;">
                    <i class="fas fa-arrow-up-from-bracket"></i>
                </a>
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
        <?php
        // 窗口化页码：显示当前页前后各2页 + 首尾 + 省略号
        $start = max(1, $page - 2);
        $end = min($total_pages, $page + 2);

        if ($start > 1): ?>
        <a href="?page=1" class="page-num">1</a>
        <?php if ($start > 2): ?>
        <span class="page-ellipsis">…</span>
        <?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start; $i <= $end; $i++): ?>
        <a href="?page=<?php echo $i; ?>" class="page-num <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <?php if ($end < $total_pages):
            if ($end < $total_pages - 1): ?>
        <span class="page-ellipsis">…</span>
            <?php endif; ?>
        <a href="?page=<?php echo $total_pages; ?>" class="page-num"><?php echo $total_pages; ?></a>
        <?php endif; ?>
    </div>

    <?php if ($page < $total_pages): ?>
    <a href="?page=<?php echo $page + 1; ?>" class="page-btn page-next">下一页 →</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>

<?php
if (!function_exists('time_ago')):
function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    if ($diff < 60) return $diff . '秒前';
    if ($diff < 3600) return floor($diff / 60) . '分钟前';
    if ($diff < 86400) return floor($diff / 3600) . '小时前';
    if ($diff < 2592000) return floor($diff / 86400) . '天前';
    return date('Y年m月d日', $timestamp);
}
endif;

include __DIR__ . '/footer.php';
?>
