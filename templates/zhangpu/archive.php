<?php
/**
 * ZhangPu Theme - Archive Page
 * 按月份分组所有文章
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', 'Zhang Pu');
$page_title = '归档';

$db = get_db();
$result = $db->query("SELECT id, title, slug, created_at FROM posts
                      WHERE status = 'published' AND deleted_at IS NULL
                      ORDER BY created_at DESC");
$all_posts = $result->fetch_all(MYSQLI_ASSOC);

// 按月份分组
$archives = [];
foreach ($all_posts as $p) {
    $ym = date('Y-m', strtotime($p['created_at']));
    if (!isset($archives[$ym])) $archives[$ym] = [];
    $archives[$ym][] = $p;
}

$recent_posts = get_recent_posts(10);
$categories = get_categories();

include __DIR__ . '/header.php';
?>

<div class="zp-row">
    <div id="zp-primary" class="zp-col-8" role="main">
        <h2 class="zp-archive-title">文章归档 — 共 <?= count($all_posts) ?> 篇</h2>

        <?php if (empty($archives)): ?>
            <p>暂无文章。</p>
        <?php else: ?>
            <?php foreach ($archives as $ym => $posts): ?>
                <section class="zp-archive-section" id="<?= e($ym) ?>">
                    <h3 class="zp-archive-month"><?= e(date('F Y', strtotime($ym . '-01'))) ?> <small>(<?= count($posts) ?>)</small></h3>
                    <ul class="zp-archive-list">
                        <?php foreach ($posts as $p): ?>
                            <li>
                                <span class="zp-archive-date"><?= date('m-d', strtotime($p['created_at'])) ?></span>
                                <a href="/post/<?= slug_url($p['slug']) ?>" class="zp-archive-link"><?= e($p['title']) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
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
                    <li><a href="/category/<?= slug_url($cat['slug']) ?>"><?= e($cat['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </aside>
</div>

<?php include __DIR__ . '/footer.php'; ?>