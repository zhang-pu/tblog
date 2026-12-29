<?php
/**
 * Paper Template - Home Page
 * 首页：像一封封信的列表，印章装饰
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', '掌浦博客');
$page_title = $site_name;

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '10'));

$posts = get_posts($page, $per_page);
$total_posts = get_total_posts();
$total_pages = ceil($total_posts / $per_page);

$recent_posts = get_recent_posts(5);
$categories = get_categories();

include __DIR__ . '/header.php';
?>

<?php if (empty($posts)): ?>
    <div class="empty-state">
        <p>暂无文章</p>
    </div>
<?php else: ?>
    <div class="letter-list">
        <?php foreach ($posts as $i => $post): ?>
        <article class="letter">
            <div class="letter-date">
                <?= date('Y年n月j日', strtotime($post['created_at'])) ?>
            </div>
            <h2 class="letter-title">
                <a href="/post/<?= slug_url($post['slug']) ?>">
                    <span class="letter-cat"><?= e($post['category_name']) ?></span>
                    <?= e($post['title']) ?>
                </a>
            </h2>
            <p class="letter-excerpt">
                <?= e($post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 140)) ?>
            </p>
            <div class="letter-meta">
                <span>
                    <?php if (!empty($post['category_slug'])): ?>
                        分类：<?= e($post['category_name']) ?>
                    <?php endif; ?>
                </span>
                <span class="dot">·</span>
                <span>👁 <?= (int)$post['views'] ?> 阅</span>
                <a href="/post/<?= slug_url($post['slug']) ?>" class="letter-more">展信阅读 →</a>
            </div>
            <?php if ($i === 0): ?>
                <div class="seal">张璞</div>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>

    <?php if ($total_pages > 1): ?>
    <nav class="pagination-paper">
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