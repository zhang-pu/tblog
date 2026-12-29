<?php
/**
 * Chirp Theme - Single Post
 * Twitter/X 风格文章详情页
 */
require_once __DIR__ . '/../../config.php';
require_once INCLUDE_PATH . 'function.common.php';
require_once INCLUDE_PATH . 'function.post.php';
require_once INCLUDE_PATH . 'function.comment.php';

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

// 处理评论提交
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
        $comment_message = '<div class="comment-msg error">请填写昵称和评论内容</div>';
    } else {
        if (create_comment($data)) {
            $comment_message = '<div class="comment-msg success">评论已提交，等待审核</div>';
            $data = ['post_id' => $post['id'], 'author' => '', 'email' => '', 'url' => '', 'content' => ''];
        } else {
            $comment_message = '<div class="comment-msg error">评论提交失败</div>';
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="tweet-detail">
    <!-- 文章头部 -->
    <div class="detail-header">
        <div class="detail-meta">
            <div class="detail-avatar">
                <div class="avatar-placeholder"><i class="fas fa-user"></i></div>
            </div>
            <div class="detail-author-info">
                <span class="detail-author"><?php echo e(get_setting('site_name', 'TBlog')); ?></span>
                <span class="detail-handle">@<?php echo e(get_setting('site_name', 'blog')); ?></span>
            </div>
        </div>
        <div class="detail-time">
            <?php echo date('Y年m月d日 H:i', strtotime($post['created_at'])); ?>
        </div>
    </div>

    <!-- 文章标题与内容 -->
    <article class="detail-body">
        <h1 class="detail-title"><?php echo e($post['title']); ?></h1>

        <?php if (!empty($post['cover'])): ?>
        <div class="detail-cover">
            <img src="<?php echo e($post['cover']); ?>" alt="<?php echo e($post['title']); ?>">
        </div>
        <?php endif; ?>

        <div class="detail-content">
            <?php echo $post['content']; ?>
        </div>

        <!-- 分类标签 -->
        <?php if (!empty($post['category_name'])): ?>
        <div class="detail-category">
            <a href="<?php echo $base_url; ?>category/<?php echo slug_url($post['category_slug']); ?>">
                <i class="fas fa-hashtag"></i> <?php echo e($post['category_name']); ?>
            </a>
        </div>
        <?php endif; ?>

        <!-- 互动统计 -->
        <div class="detail-stats">
            <span><i class="far fa-eye"></i> <?php echo $post['views']; ?> 次阅读</span>
            <span><i class="far fa-comment"></i> <?php echo count($comments); ?> 条评论</span>
        </div>

        <!-- 操作按钮 -->
        <div class="detail-actions">
            <a href="<?php echo $base_url; ?>" class="action-btn"><i class="fas fa-arrow-left"></i> 返回首页</a>
            <a href="#" class="action-btn" onclick="window.open('https://twitter.com/intent/tweet?text=<?php echo urlencode($post['title']); ?>&url=<?php echo urlencode(($base_url ?: '/') . 'post/' . $post['slug']); ?>','_blank');return false;">
                <i class="fab fa-twitter"></i> 分享
            </a>
        </div>
    </article>

    <!-- 评论区域 -->
    <section class="comments-section">
        <h2 class="comments-title">
            <i class="far fa-comment-dots"></i> 回复
            <span class="comments-count">(<?php echo count($comments); ?>)</span>
        </h2>

        <?php echo $comment_message; ?>

        <!-- 评论表单 -->
        <div class="comment-form-wrapper">
            <div class="comment-form-avatar">
                <div class="avatar-placeholder small"><i class="fas fa-user"></i></div>
            </div>
            <form method="post" class="comment-form">
                <input type="hidden" name="action" value="add_comment">
                <div class="comment-form-fields">
                    <input type="text" name="author" placeholder="昵称 *" required class="comment-input">
                    <input type="email" name="email" placeholder="邮箱（不会公开）" class="comment-input">
                    <input type="url" name="url" placeholder="网站（可选）" class="comment-input">
                </div>
                <textarea name="content" placeholder="写下你的回复..." rows="3" required class="comment-textarea"></textarea>
                <button type="submit" class="comment-submit">回复</button>
            </form>
        </div>

        <!-- 评论列表 -->
        <?php if ($comments): ?>
        <div class="comments-list">
            <?php foreach ($comments as $c): ?>
            <div class="comment-card">
                <div class="comment-avatar">
                    <div class="avatar-placeholder small"><i class="fas fa-user"></i></div>
                </div>
                <div class="comment-body">
                    <div class="comment-header">
                        <?php if (!empty($c['url'])): ?>
                            <a href="<?php echo e($c['url']); ?>" target="_blank" rel="nofollow" class="comment-author"><?php echo e($c['author']); ?></a>
                        <?php else: ?>
                            <span class="comment-author"><?php echo e($c['author']); ?></span>
                        <?php endif; ?>
                        <span class="comment-date"><?php echo date('m月d日', strtotime($c['created_at'])); ?></span>
                    </div>
                    <div class="comment-text"><?php echo nl2br(e($c['content'])); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="comments-empty">
            <p>还没有回复，来写下第一条吧</p>
        </div>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/footer.php'; ?>
