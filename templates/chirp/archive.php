<?php
/**
 * Chirp Theme - Archive
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';

$base_url = '/';
$page_title = '文章归档';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '20'));

$posts = get_posts($page, $per_page);
$total_posts = get_total_posts();
$total_pages = ceil($total_posts / $per_page);

include __DIR__ . '/header.php';
?>

<div class="archive-page">
    <div class="archive-stats">
        <i class="far fa-calendar-alt"></i> 共 <strong><?php echo $total_posts; ?></strong> 篇文章
    </div>

    <?php if ($posts): ?>
    <div class="archive-list">
        <?php 
        $current_year = '';
        $current_month = '';
        foreach ($posts as $post):
            $year = date('Y', strtotime($post['created_at']));
            $month = date('m', strtotime($post['created_at']));
        ?>
        <?php if ($year !== $current_year): $current_year = $year; ?>
        <div class="archive-year"><?php echo $year; ?></div>
        <?php endif; ?>
        <?php if ($month !== $current_month): $current_month = $month; ?>
        <div class="archive-month"><?php echo (int)$month; ?> 月</div>
        <?php endif; ?>
        <div class="archive-item">
            <span class="archive-date"><?php echo date('d日', strtotime($post['created_at'])); ?></span>
            <a href="<?php echo $base_url; ?>post/<?php echo slug_url($post['slug']); ?>" class="archive-link">
                <?php echo e($post['title']); ?>
            </a>
        </div>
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
    <?php else: ?>
    <div class="empty-timeline">
        <p>暂无文章</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
