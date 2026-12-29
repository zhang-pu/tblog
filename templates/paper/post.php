<?php
/**
 * Paper Template - Post Detail Page
 * 文章详情：信纸式排版 + 竖排日期 + 印章落款
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.comment.php';
require_once INCLUDE_PATH . 'function.tag.php';
require_once INCLUDE_PATH . 'function.category.php';

$site_name = get_setting('site_name', '掌浦博客');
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

// 随机文章（排除当前文章）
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
            $comment_message = '<div class="comment-success">墨迹已留，待审</div>';
            $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
        } else {
            $comment_message = '<div class="comment-error">提交失败</div>';
        }
    }
} else {
    $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
}

include __DIR__ . '/header.php';
?>

<div class="post-layout">
    <article class="post-paper">
        <div class="post-date"><?= date('Y · n · j', strtotime($post['created_at'])) ?></div>
        <h1 class="post-title"><?= e($post['title']) ?></h1>
        <div class="post-byline">
            <span class="cat"><?= e($post['category_name']) ?></span>
            <span class="dot">·</span>
            <span>👁 <?= (int)$post['views'] ?> 阅</span>
            <span class="dot">·</span>
            <span>评 <?= count($comments) ?></span>
        </div>

        <div class="post-content-body">
            <?= $post['content'] ?>
        </div>

        <?php if (!empty($post_tags)): ?>
        <div class="post-tags-paper">
            <span class="tags-label">标签：</span>
            <?php foreach ($post_tags as $t): ?>
            <a href="/tag/<?= slug_url($t['slug']) ?>" class="tag-link"><?= e($t['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="post-seal">
            <span class="seal-stamp">张璞</span>
        </div>

        <section class="comment-section">
            <h3 class="comment-title">评 · 论 (<?= count($comments) ?>)</h3>

            <?= $comment_message ?>

            <?php if (empty($comments)): ?>
                <p class="no-comments">暂无评论，落笔两句？</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                <div class="comment-item">
                    <div class="comment-author"><?= e($comment['author']) ?></div>
                    <div class="comment-date"><?= date('Y年n月j日 H:i', strtotime($comment['created_at'])) ?></div>
                    <div class="comment-body"><?= nl2br(e($comment['content'])) ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="comment-form">
                <h3>留下墨迹</h3>
                <form method="post">
                    <input type="hidden" name="action" value="add_comment">
                    <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                    <div class="form-group">
                        <label>署名</label>
                        <input type="text" name="author" placeholder="你的名字" value="<?= e($data['author']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>邮箱（可选）</label>
                        <input type="email" name="email" placeholder="不会公开" value="<?= e($data['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label>留言</label>
                        <textarea name="content" placeholder="想说的话..." rows="5" required><?= e($data['content']) ?></textarea>
                    </div>
                    <button type="submit" class="btn-submit">提 · 交</button>
                </form>
            </div>
        </section>
    </article>

    <aside class="paper-sidebar">
        <div class="sidebar-paper-widget">
            <h3>🎲 随机文章</h3>
            <ul class="random-post-list">
                <?php foreach ($random_posts as $rp): ?>
                <li>
                    <a href="/post/<?= slug_url($rp['slug']) ?>" title="<?= e($rp['title']) ?>">
                        <span class="random-title"><?= e($rp['title']) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="sidebar-paper-widget">
            <h3>📁 分类</h3>
            <ul class="category-list-paper">
                <?php foreach ($categories as $cat): ?>
                <li>
                    <a href="/category/<?= slug_url($cat['slug']) ?>">
                        <span class="cat-name"><?= e($cat['name']) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </aside>
</div>

<?php include __DIR__ . '/footer.php'; ?>