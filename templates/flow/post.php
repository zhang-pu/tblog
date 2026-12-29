<?php
/**
 * Flow Template - Single Post
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.comment.php';
require_once INCLUDE_PATH . 'function.category.php';

$base_url = '';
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
        $comment_message = '<div class="comment-error">请填写昵称和评论内容</div>';
    } else {
        if (create_comment($data)) {
            $comment_message = '<div class="comment-success">评论已提交，等待审核</div>';
            $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
        } else {
            $comment_message = '<div class="comment-error">评论提交失败</div>';
        }
    }
} else {
    $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
}

include __DIR__ . '/header.php';
?>

<div class="main-area">
    <article class="post-single">
        <header class="post-header">
            <div class="post-meta">
                <a href="<?php echo $base_url; ?>category/<?php echo slug_url($post['category_slug']); ?>" class="category-tag"><?php echo e($post['category_name']); ?></a>
                <span class="post-date"><?php echo date('Y-m-d', strtotime($post['created_at'])); ?></span>
                <span class="post-views">👁 <?php echo $post['views']; ?> 次阅读</span>
            </div>
            <h1 class="post-title"><?php echo e($post['title']); ?></h1>
            <?php if (!empty($post['cover'])): ?>
            <div class="post-cover"><img src="<?php echo e($post['cover']); ?>" alt="<?php echo e($post['title']); ?>" loading="lazy"></div>
            <?php endif; ?>
        </header>

        <div class="post-content">
            <?php echo $post['content']; ?>
        </div>

        <?php
        // 显示标签
        require_once INCLUDE_PATH . 'function.tag.php';
        $post_tags = get_post_tags($post['id']);
        if (!empty($post_tags)):
        ?>
        <div class="post-tags">
            <span class="tags-label">🏷️ 标签：</span>
            <?php foreach ($post_tags as $t): ?>
            <a href="<?php echo $base_url; ?>tag/<?php echo slug_url($t['slug']); ?>" class="tag-link"><?php echo e($t['name']); ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </article>

    <section class="comments-section">
        <h3>💬 评论 (<?php echo count($comments); ?>)</h3>

        <?php if (!empty($comment_message)): ?>
        <?php echo $comment_message; ?>
        <?php endif; ?>

        <div class="comment-list">
            <?php if (!empty($comments)): ?>
            <?php foreach ($comments as $comment): ?>
            <div class="comment-item">
                <div class="comment-author"><?php echo e($comment['author']); ?></div>
                <div class="comment-date"><?php echo date('Y-m-d H:i', strtotime($comment['created_at'])); ?></div>
                <div class="comment-content"><?php echo e($comment['content']); ?></div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <p class="no-comments">暂无评论，来说两句吧~</p>
            <?php endif; ?>
        </div>

        <form method="POST" class="comment-form">
            <input type="hidden" name="action" value="add_comment">
            <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
            <h4>发表评论</h4>
            <div class="form-row">
                <input type="text" name="author" placeholder="昵称 *" value="<?php echo e($data['author']); ?>" required>
                <input type="email" name="email" placeholder="邮箱" value="<?php echo e($data['email']); ?>">
            </div>
            <input type="url" name="url" placeholder="网站" value="<?php echo e($data['url']); ?>">
            <textarea name="content" rows="4" placeholder="评论内容 *" required><?php echo e($data['content']); ?></textarea>
            <button type="submit" class="btn-submit">提交评论</button>
        </form>
    </section>
</div>

<aside class="sidebar-area">
    <div class="sidebar-widget">
        <h3>🎲 随机文章</h3>
        <ul class="random-post-list">
            <?php foreach ($random_posts as $rp): ?>
            <li>
                <a href="<?php echo $base_url; ?>post/<?php echo slug_url($rp['slug']); ?>" title="<?php echo e($rp['title']); ?>">
                    <span class="random-title"><?php echo e($rp['title']); ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="sidebar-widget">
        <h3>📁 分类</h3>
        <ul class="category-list">
            <?php foreach ($categories as $cat): ?>
            <li>
                <a href="<?php echo $base_url; ?>category/<?php echo slug_url($cat['slug']); ?>">
                    <span class="cat-name"><?php echo e($cat['name']); ?></span>
                    <span class="cat-count"><?php echo get_category_count($cat['id']); ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>

<?php include __DIR__ . '/footer.php'; ?>