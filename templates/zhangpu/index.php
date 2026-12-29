<?php
/**
 * ZhangPu Theme - Home Page
 * 仿 zhangpu.cc：左 2/3 文章列表 + 右 1/3 侧栏
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', 'Zhang Pu');
$page_title = $site_name;

// 搜索
$keyword = trim($_GET['s'] ?? '');

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = intval(get_setting('posts_per_page', '10'));

if (!empty($keyword)) {
    // 简易搜索：LIKE title/content
    $db = get_db();
    $offset = ($page - 1) * $per_page;
    $like = '%' . $keyword . '%';
    $stmt = $db->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug
                          FROM posts p LEFT JOIN categories c ON p.category_id = c.id
                          WHERE p.deleted_at IS NULL AND p.status='published'
                            AND (p.title LIKE ? OR p.content LIKE ?)
                          ORDER BY p.created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param('ssii', $like, $like, $per_page, $offset);
    $stmt->execute();
    $posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $count_stmt = $db->prepare("SELECT COUNT(*) AS c FROM posts WHERE deleted_at IS NULL AND status='published' AND (title LIKE ? OR content LIKE ?)");
    $count_stmt->bind_param('ss', $like, $like);
    $count_stmt->execute();
    $total_posts = (int)$count_stmt->get_result()->fetch_assoc()['c'];
    $page_title = '搜索: ' . $keyword;
} else {
    $posts = get_posts($page, $per_page);
    $total_posts = get_total_posts();
}

$total_pages = ceil($total_posts / $per_page);

$recent_posts = get_recent_posts(10);
$categories = get_categories();
// 最近评论功能依赖 get_all_comments()，该函数在 tblog include/ 中未定义，故注释掉
// $recent_comments = array_slice(get_all_comments('approved'), 0, 5);

include __DIR__ . '/header.php';
?>

<div class="zp-row">
    <div id="zp-primary" class="zp-col-8" role="main">
        <?php if (!empty($keyword)): ?>
            <h2 class="zp-archive-title">搜索 "<?= e($keyword) ?>" — 共 <?= $total_posts ?> 条结果</h2>
        <?php endif; ?>

        <?php if (empty($posts)): ?>
            <article class="zp-post zp-empty">
                <div class="zp-post-content"><p>暂无文章。</p></div>
            </article>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
            <article class="zp-post" itemscope itemtype="http://schema.org/BlogPosting">
                <h2 class="zp-post-title" itemprop="name headline">
                    <a itemprop="url" href="/post/<?= slug_url($post['slug']) ?>"><?= e($post['title']) ?></a>
                </h2>
                <ul class="zp-post-meta">
                    <li itemprop="author">作者: <a itemprop="name" href="/" rel="author"><?= e(get_setting('site_name', 'Zhang Pu')) ?></a></li>
                    <li>时间: <time datetime="<?= date('c', strtotime($post['created_at'])) ?>" itemprop="datePublished"><?= date('F j, Y', strtotime($post['created_at'])) ?></time></li>
                    <?php if (!empty($post['category_name'])): ?>
                    <li>分类: <a href="/category/<?= slug_url($post['category_slug']) ?>"><?= e($post['category_name']) ?></a></li>
                    <?php endif; ?>
                    <li itemprop="interactionCount"><a itemprop="discussionUrl" href="/post/<?= slug_url($post['slug']) ?>#zp-comments">评论</a></li>
                </ul>
                <div class="zp-post-content" itemprop="articleBody">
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
                <?php
                $qs = $_GET;
                $build_url = function($p) use ($qs, $keyword) {
                    $qs['page'] = $p;
                    return '?' . http_build_query($qs);
                };
                ?>
                <?php if ($page > 1): ?>
                    <a href="<?= $build_url($page - 1) ?>">← 上一页</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="zp-current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= $build_url($i) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="<?= $build_url($page + 1) ?>">下一页 →</a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div><!-- /#zp-primary -->

    <aside id="zp-secondary" class="zp-col-4 zp-hidden-tb" role="complementary">
        <section class="zp-widget">
            <h3 class="zp-widget-title">最新文章</h3>
            <ul class="zp-widget-list">
                <?php foreach ($recent_posts as $rp): ?>
                    <li><a href="/post/<?= slug_url($rp['slug']) ?>"><?= e($rp['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <?php /* 最近回复 widget 已移除（依赖未定义的 get_all_comments）*/ ?>

        <section class="zp-widget">
            <h3 class="zp-widget-title">分类</h3>
            <ul class="zp-widget-list">
                <?php foreach ($categories as $cat): ?>
                    <li><a href="/category/<?= slug_url($cat['slug']) ?>"><?= e($cat['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="zp-widget">
            <h3 class="zp-widget-title">归档</h3>
            <ul class="zp-widget-list">
                <?php
                $db = get_db();
                $arc = $db->query("SELECT DISTINCT DATE_FORMAT(created_at, '%Y-%m') AS ym, DATE_FORMAT(created_at, '%M %Y') AS label
                                   FROM posts WHERE deleted_at IS NULL AND status='published'
                                   ORDER BY created_at DESC LIMIT 24");
                while ($r = $arc->fetch_assoc()):
                    $y = substr($r['ym'], 0, 4);
                    $m = substr($r['ym'], 5, 2);
                ?>
                    <li><a href="/archive#<?= e($r['ym']) ?>"><?= e($r['label']) ?></a></li>
                <?php endwhile; ?>
            </ul>
        </section>

        <section class="zp-widget">
            <h3 class="zp-widget-title">其它</h3>
            <ul class="zp-widget-list">
                <li><a href="/admin/">登录</a></li>
                <li><a href="/feed/">文章 RSS</a></li>
                <li><a href="/feed/comments/">评论 RSS</a></li>
            </ul>
        </section>
    </aside>
</div><!-- /.zp-row -->

<?php include __DIR__ . '/footer.php'; ?>