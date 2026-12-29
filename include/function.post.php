<?php
/**
 * Post Functions
 */

function get_posts($page = 1, $per_page = 10, $category_id = null) {
    $db = get_db();
    $offset = ($page - 1) * $per_page;
    
    $where = "WHERE p.status = 'published' AND p.deleted_at IS NULL";
    $params = [];
    $types = '';
    
    if ($category_id) {
        $where .= " AND p.category_id = ?";
        $params[] = $category_id;
        $types .= 'i';
    }
    
    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
            FROM posts p 
            LEFT JOIN categories c ON p.category_id = c.id 
            $where 
            ORDER BY p.created_at DESC 
            LIMIT ? OFFSET ?";
    $params[] = $per_page;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_total_posts($category_id = null) {
    $db = get_db();
    $where = "WHERE status = 'published' AND deleted_at IS NULL";
    $params = [];
    $types = '';
    
    if ($category_id) {
        $where .= " AND category_id = ?";
        $params[] = $category_id;
        $types .= 'i';
    }
    
    $sql = "SELECT COUNT(*) FROM posts $where";
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_row()[0];
}

function get_post_by_slug($slug) {
    $db = get_db();
    $stmt = $db->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug 
                          FROM posts p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          WHERE p.slug = ? AND p.status = 'published' AND p.deleted_at IS NULL");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc();
    
    if ($post) {
        $stmt2 = $db->prepare("UPDATE posts SET views = views + 1 WHERE id = ?");
        $stmt2->bind_param('i', $post['id']);
        $stmt2->execute();
    }
    
    return $post;
}

function get_post_by_id($id) {
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function create_post($data) {
    $db = get_db();
    $cover = $data['cover'] ?? '';
    $stmt = $db->prepare("INSERT INTO posts (title, content, excerpt, slug, category_id, template, status, cover)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('ssssssss',
        $data['title'],
        $data['content'],
        $data['excerpt'],
        $data['slug'],
        $data['category_id'],
        $data['template'],
        $data['status'],
        $cover
    );
    if (!$stmt->execute()) return false;
    $post_id = $db->insert_id;
    if (!empty($data['tags'])) {
        require_once INCLUDE_PATH . 'function.tag.php';
        $tags = is_array($data['tags']) ? $data['tags'] : array_filter(array_map('trim', explode(',', $data['tags'])));
        attach_tags_to_post($post_id, $tags);
    }
    return $post_id;
}

function update_post($id, $data) {
    $db = get_db();
    $cover = $data['cover'] ?? '';
    $stmt = $db->prepare("UPDATE posts SET title = ?, content = ?, excerpt = ?, slug = ?, category_id = ?, template = ?, status = ?, cover = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param('ssssssssi',
        $data['title'],
        $data['content'],
        $data['excerpt'],
        $data['slug'],
        $data['category_id'],
        $data['template'],
        $data['status'],
        $cover,
        $id
    );
    $result = $stmt->execute();
    if ($result && isset($data['tags'])) {
        require_once INCLUDE_PATH . 'function.tag.php';
        $tags = is_array($data['tags']) ? $data['tags'] : array_filter(array_map('trim', explode(',', $data['tags'])));
        attach_tags_to_post($id, $tags);
    }
    return $result;
}

function delete_post($id) {
    $db = get_db();
    $stmt = $db->prepare("UPDATE posts SET deleted_at = NOW() WHERE id = ?");
    $stmt->bind_param('i', $id);
    return $stmt->execute();
}

function generate_slug($title) {
    $slug = sanitize_slug($title);
    return $slug ?: 'post-' . time();
}

function get_recent_posts($limit = 5) {
    $db = get_db();
    $stmt = $db->prepare("SELECT id, title, slug, created_at FROM posts WHERE status = 'published' AND deleted_at IS NULL ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_random_posts($limit = 10, $exclude_id = 0) {
    $db = get_db();
    if ($exclude_id > 0) {
        $stmt = $db->prepare("SELECT p.id, p.title, p.slug, p.created_at, p.views, c.name AS category_name, c.slug AS category_slug FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'published' AND p.deleted_at IS NULL AND p.id != ? ORDER BY RAND() LIMIT ?");
        $stmt->bind_param('ii', $exclude_id, $limit);
    } else {
        $stmt = $db->prepare("SELECT p.id, p.title, p.slug, p.created_at, p.views, c.name AS category_name, c.slug AS category_slug FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'published' AND p.deleted_at IS NULL ORDER BY RAND() LIMIT ?");
        $stmt->bind_param('i', $limit);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
