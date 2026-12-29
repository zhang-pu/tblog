<?php
/**
 * 标签相关函数 (v1.1.2 — mysqli 版)
 * v1.1.0+ 加标签支持；v1.1.2 从 PDO 重写为 mysqli（与其他函数一致）
 */

if (!function_exists('create_tag')) {
    /**
     * 创建标签（已存在则返回 ID）
     */
    function create_tag($name) {
        $db = get_db();
        $slug = tag_slugify($name);
        $existing = $db->prepare("SELECT id FROM tags WHERE slug = ?");
        $existing->bind_param('s', $slug);
        $existing->execute();
        $row = $existing->get_result()->fetch_assoc();
        if ($row) return $row['id'];
        $stmt = $db->prepare("INSERT INTO tags (name, slug) VALUES (?, ?)");
        $stmt->bind_param('ss', $name, $slug);
        $stmt->execute();
        return $db->insert_id;
    }
}

if (!function_exists('tag_slugify')) {
    /**
     * 标签名转 slug（保留中文）
     */
    function tag_slugify($name) {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9一-龥]+/u', '-', $slug);
        $slug = trim($slug, '-');
        return $slug ?: 'tag-' . substr(md5($name), 0, 6);
    }
}

if (!function_exists('attach_tags_to_post')) {
    /**
     * 给文章绑定标签（先清空旧的）
     */
    function attach_tags_to_post($post_id, array $tag_names) {
        $db = get_db();
        $stmt = $db->prepare("DELETE FROM post_tags WHERE post_id = ?");
        $stmt->bind_param('i', $post_id);
        $stmt->execute();
        foreach ($tag_names as $name) {
            $name = trim($name);
            if (empty($name)) continue;
            $tag_id = create_tag($name);
            $rel = $db->prepare("INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)");
            $rel->bind_param('ii', $post_id, $tag_id);
            $rel->execute();
        }
    }
}

if (!function_exists('get_post_tags')) {
    /**
     * 获取文章的所有标签
     */
    function get_post_tags($post_id) {
        $db = get_db();
        $stmt = $db->prepare(
            "SELECT t.* FROM tags t
             JOIN post_tags pt ON t.id = pt.tag_id
             WHERE pt.post_id = ?
             ORDER BY t.name"
        );
        $stmt->bind_param('i', $post_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('get_all_tags')) {
    /**
     * 获取所有标签（带文章计数）
     */
    function get_all_tags() {
        $db = get_db();
        $result = $db->query(
            "SELECT t.*, COUNT(pt.post_id) as post_count
             FROM tags t
             LEFT JOIN post_tags pt ON t.id = pt.tag_id
             GROUP BY t.id
             HAVING post_count > 0
             ORDER BY post_count DESC, t.name"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('get_posts_by_tag')) {
    /**
     * 按标签获取文章列表
     */
    function get_posts_by_tag($tag_slug, $page = 1, $per_page = 10) {
        $db = get_db();
        $offset = ($page - 1) * $per_page;
        $tag = $db->prepare("SELECT * FROM tags WHERE slug = ?");
        $tag->bind_param('s', $tag_slug);
        $tag->execute();
        $tag = $tag->get_result()->fetch_assoc();
        if (!$tag) return ['posts' => [], 'total' => 0, 'tag' => null];

        $total_stmt = $db->prepare("SELECT COUNT(*) AS cnt FROM post_tags WHERE tag_id = ?");
        $total_stmt->bind_param('i', $tag['id']);
        $total_stmt->execute();
        $total = $total_stmt->get_result()->fetch_assoc()['cnt'];

        $stmt = $db->prepare(
            "SELECT p.*, c.name as category_name, c.slug as category_slug
             FROM posts p
             JOIN post_tags pt ON p.id = pt.post_id
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE pt.tag_id = ? AND p.status = 'published' AND p.deleted_at IS NULL
             ORDER BY p.created_at DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bind_param('iii', $tag['id'], $per_page, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        return ['posts' => $result->fetch_all(MYSQLI_ASSOC), 'total' => $total, 'tag' => $tag];
    }
}