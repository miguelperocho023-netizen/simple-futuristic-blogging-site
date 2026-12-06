<?php
// Older installations have no metadata table. Their existing posts are public.
function has_post_metadata(PDO $pdo): bool {
    try {
        $pdo->query('SELECT post_id, status FROM post_meta WHERE 1 = 0');
        return true;
    } catch (PDOException $e) {
        $missing = $e->getCode() === '42S02' || ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' && strpos($e->getMessage(), 'no such table') !== false);
        if ($missing) return false;
        throw $e;
    }
}
function ensure_post_metadata(PDO $pdo): void {
    if (!has_post_metadata($pdo)) $pdo->exec("CREATE TABLE IF NOT EXISTS post_meta (post_id INTEGER PRIMARY KEY, status VARCHAR(20) NOT NULL DEFAULT 'published')");
}
function has_post_image(PDO $pdo): bool {
    try { $pdo->query('SELECT image_path FROM posts WHERE 1 = 0'); return true; }
    catch (PDOException $e) {
        $missing = $e->getCode() === '42S22' || ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' && strpos($e->getMessage(), 'no such column') !== false);
        if ($missing) return false;
        throw $e;
    }
}
function public_posts(PDO $pdo): array {
    $where = has_post_metadata($pdo) ? " WHERE NOT EXISTS (SELECT 1 FROM post_meta m WHERE m.post_id = posts.id AND m.status <> 'published')" : '';
    return $pdo->query('SELECT id, title, excerpt, category, created_at' . (has_post_image($pdo) ? ', image_path' : '') . ' FROM posts' . $where . ' ORDER BY created_at DESC')->fetchAll();
}
function public_post(PDO $pdo, int $id) {
    $where = has_post_metadata($pdo) ? " AND NOT EXISTS (SELECT 1 FROM post_meta m WHERE m.post_id = posts.id AND m.status <> 'published')" : '';
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?' . $where);
    $stmt->execute([$id]);
    return $stmt->fetch();
}
