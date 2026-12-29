<?php
/**
 * Dengxia Template - Post Detail Page
 * 夜读文章：进度条 + 衬线正文 + 灯笼印章落款
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.comment.php';
require_once INCLUDE_PATH . 'function.tag.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', '灯下');
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect_home();
}

$post = get_post_by_slug($slug);

if (!$post) {
    redirect_home();
}

$page_title = $post['title'];
$comments = get_comments($post['id']);
$post_tags = get_post_tags($post['id']);

$random_posts = get_random_posts(10, $post['id']);
$categories = get_categories();

// Handle comment submission
$comment_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'add_comment') {
    $data = [
        'post_id' => $post['id'],
        'author' => trim($_POST['author'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'url' => trim($_POST['url'] ?? ''),
        'content' => trim($_POST['content'] ?? '')
    ];

    if (empty($data['author']) || empty($data['content'])) {
        $comment_message = '<div class="comment-error">请填写署名和留言</div>';
    } else {
        if (create_comment($data)) {
            $comment_message = '<div class="comment-success">留言已下灯，待审</div>';
            $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
        } else {
            $comment_message = '<div class="comment-error">提交失败</div>';
        }
    }
} else {
    $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
}

$seal_text = function_exists('mb_substr') ? mb_substr(strip_tags($site_name), 0, 2) : '灯下';

include __DIR__ . '/header.php';
?>

<div class="dx-progress" id="dxProgress"></div>

<div class="dx-post-layout">
    <article class="dx-post">
        <h1 class="dx-post-title"><?= e($post['title']) ?></h1>
        <div class="dx-post-byline">
            <span class="byline-date"><?= date('Y · n · j', strtotime($post['created_at'])) ?></span>
            <span class="dot">·</span>
            <span class="byline-cat"><?= e($post['category_name']) ?></span>
            <span class="dot">·</span>
            <span>👁 <?= (int)$post['views'] ?></span>
            <span class="dot">·</span>
            <span>评 <?= count($comments) ?></span>
        </div>

        <div class="dx-post-body">
            <?= $post['content'] ?>
        </div>

        <?php if (!empty($post_tags)): ?>
        <div class="dx-post-tags">
            <?php foreach ($post_tags as $t): ?>
            <a href="/tag/<?= slug_url($t['slug']) ?>" class="dx-tag">#<?= e($t['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="dx-post-seal"><span class="seal-stamp"><?= e($seal_text) ?></span></div>

        <section class="dx-comments">
            <h3 class="dx-comments-title">评论 (<?= count($comments) ?>)</h3>

            <?= $comment_message ?>

            <?php if (empty($comments)): ?>
                <p class="no-comments">还没有人在灯下说话</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                <div class="dx-comment-item">
                    <div class="dx-comment-head">
                        <span class="dx-comment-author"><?= e($comment['author']) ?></span>
                        <span class="dx-comment-date"><?= date('Y-n-j H:i', strtotime($comment['created_at'])) ?></span>
                    </div>
                    <div class="dx-comment-body"><?= nl2br(e($comment['content'])) ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="dx-comment-form">
                <h3>留一盏言</h3>
                <form method="post">
                    <input type="hidden" name="action" value="add_comment">
                    <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                    <div class="dx-form-group">
                        <label>署名</label>
                        <input type="text" name="author" placeholder="你的名字" value="<?= e($data['author']) ?>" required>
                    </div>
                    <div class="dx-form-group">
                        <label>邮箱（可选）</label>
                        <input type="email" name="email" placeholder="不会公开" value="<?= e($data['email']) ?>">
                    </div>
                    <div class="dx-form-group">
                        <label>留言</label>
                        <textarea name="content" placeholder="想说的话..." rows="5" required><?= e($data['content']) ?></textarea>
                    </div>
                    <button type="submit" class="dx-btn-submit">提 交</button>
                </form>
            </div>
        </section>
    </article>

    <aside class="dx-sidebar">
        <div class="dx-widget">
            <h3>🎲 随机一篇</h3>
            <ul class="dx-random-list">
                <?php foreach ($random_posts as $rp): ?>
                <li><a href="/post/<?= slug_url($rp['slug']) ?>"><?= e($rp['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="dx-widget">
            <h3>📁 分类</h3>
            <ul class="dx-cat-list">
                <?php foreach ($categories as $cat): ?>
                <li><a href="/category/<?= slug_url($cat['slug']) ?>"><?= e($cat['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </aside>
</div>

<script>
(function () {
    var bar = document.getElementById('dxProgress');
    if (!bar) return;
    window.addEventListener('scroll', function () {
        var h = document.documentElement;
        var max = h.scrollHeight - h.clientHeight;
        bar.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + '%';
    }, { passive: true });
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>