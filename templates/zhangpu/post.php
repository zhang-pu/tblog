<?php
/**
 * ZhangPu Theme - Post Detail Page
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.comment.php';
require_once INCLUDE_PATH . 'function.tag.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', 'Zhang Pu');
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect_home();
}

$post = get_post_by_slug($slug);

if (!$post) {
    redirect_home();
}

$page_title = $post['title'];
$pageDesc = $post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 140);

$comments = get_comments($post['id']);
$post_tags = get_post_tags($post['id']);
$recent_posts = get_recent_posts(10);
$categories = get_categories();
// 最近回复 widget 依赖未定义的 get_all_comments()，已移除
// $recent_comments = array_slice(get_all_comments('approved'), 0, 5);

// 上下篇
$db = get_db();
$prev_stmt = $db->prepare("SELECT title, slug FROM posts WHERE created_at > ? AND deleted_at IS NULL AND status='published' ORDER BY created_at ASC LIMIT 1");
$prev_stmt->bind_param('s', $post['created_at']);
$prev_stmt->execute();
$prev_post = $prev_stmt->get_result()->fetch_assoc();

$next_stmt = $db->prepare("SELECT title, slug FROM posts WHERE created_at < ? AND deleted_at IS NULL AND status='published' ORDER BY created_at DESC LIMIT 1");
$next_stmt->bind_param('s', $post['created_at']);
$next_stmt->execute();
$next_post = $next_stmt->get_result()->fetch_assoc();

// 处理评论提交
$comment_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'add_comment') {
    $data = [
        'post_id' => $post['id'],
        'author' => trim($_POST['author'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'url' => trim($_POST['url'] ?? ''),
        'content' => trim($_POST['content'] ?? ''),
    ];
    if (empty($data['author']) || empty($data['content'])) {
        $comment_message = '<div class="zp-comment-error">请填写署名和留言</div>';
    } else {
        if (create_comment($data)) {
            $comment_message = '<div class="zp-comment-success">留言已提交，等待审核</div>';
            $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
        } else {
            $comment_message = '<div class="zp-comment-error">提交失败或触发限流，稍后再试</div>';
        }
    }
} else {
    $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
}

include __DIR__ . '/header.php';
?>

<div class="zp-row">
    <div id="zp-primary" class="zp-col-8" role="main">
        <article class="zp-post zp-single" itemscope itemtype="http://schema.org/BlogPosting">
            <h1 class="zp-post-title zp-solo" itemprop="name headline"><?= e($post['title']) ?></h1>
            <ul class="zp-post-meta">
                <li>作者: <a href="/" rel="author"><?= e($site_name) ?></a></li>
                <li>时间: <time datetime="<?= date('c', strtotime($post['created_at'])) ?>" itemprop="datePublished"><?= date('F j, Y', strtotime($post['created_at'])) ?></time></li>
                <?php if (!empty($post['category_name'])): ?>
                <li>分类: <a href="/category/<?= slug_url($post['category_slug']) ?>"><?= e($post['category_name']) ?></a></li>
                <?php endif; ?>
                <li>👁 <?= (int)$post['views'] ?> 阅</li>
            </ul>

            <div class="zp-post-content" itemprop="articleBody">
                <?= $post['content'] ?>
            </div>

            <?php if (!empty($post_tags)): ?>
            <div class="zp-tags">
                <span class="zp-tags-label">标签:</span>
                <?php foreach ($post_tags as $t): ?>
                    <a href="/tag/<?= slug_url($t['slug']) ?>" class="zp-tag"><?= e($t['name']) ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <ul class="zp-post-near">
                <li class="zp-prev">
                    <?php if ($prev_post): ?>
                        ← 上一篇: <a href="/post/<?= slug_url($prev_post['slug']) ?>"><?= e($prev_post['title']) ?></a>
                    <?php else: ?>
                        &nbsp;
                    <?php endif; ?>
                </li>
                <li class="zp-next">
                    <?php if ($next_post): ?>
                        下一篇: <a href="/post/<?= slug_url($next_post['slug']) ?>"><?= e($next_post['title']) ?> →</a>
                    <?php else: ?>
                        &nbsp;
                    <?php endif; ?>
                </li>
            </ul>

            <section id="zp-comments" class="zp-comment-section">
                <h2 class="zp-comment-title">评论 (<?= count($comments) ?>)</h2>

                <?= $comment_message ?>

                <?php if (empty($comments)): ?>
                    <p class="zp-no-comments">暂无评论。</p>
                <?php else: ?>
                    <ol class="zp-comment-list">
                        <?php foreach ($comments as $i => $comment): ?>
                        <li id="comment-<?= (int)$comment['id'] ?>" class="zp-comment-item zp-comment-level-<?= $i % 2 ? 'even' : 'odd' ?>">
                            <div class="zp-comment-author">
                                <cite class="zp-comment-cite"><?= e($comment['author']) ?></cite>
                            </div>
                            <div class="zp-comment-meta">
                                <time datetime="<?= date('c', strtotime($comment['created_at'])) ?>">
                                    <?= date('Y-m-d H:i', strtotime($comment['created_at'])) ?>
                                </time>
                            </div>
                            <div class="zp-comment-body">
                                <?= nl2br(e($comment['content'])) ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <div id="zp-respond" class="zp-comment-form">
                    <h3>发表留言</h3>
                    <form method="post">
                        <input type="hidden" name="action" value="add_comment">
                        <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                        <p class="zp-form-group">
                            <label for="zp-author">署名 <span class="zp-required">*</span></label>
                            <input type="text" id="zp-author" name="author" placeholder="你的名字" value="<?= e($data['author']) ?>" required>
                        </p>
                        <p class="zp-form-group">
                            <label for="zp-email">邮箱</label>
                            <input type="email" id="zp-email" name="email" placeholder="不会公开" value="<?= e($data['email']) ?>">
                        </p>
                        <p class="zp-form-group">
                            <label for="zp-url">网站</label>
                            <input type="url" id="zp-url" name="url" placeholder="https://" value="<?= e($data['url']) ?>">
                        </p>
                        <p class="zp-form-group">
                            <label for="zp-content">留言 <span class="zp-required">*</span></label>
                            <textarea id="zp-content" name="content" rows="6" placeholder="说点什么…" required><?= e($data['content']) ?></textarea>
                        </p>
                        <p>
                            <button type="submit" class="zp-btn-submit">提交留言</button>
                        </p>
                    </form>
                </div>
            </section>
        </article>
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
    </aside>
</div><!-- /.zp-row -->

<?php include __DIR__ . '/footer.php'; ?>