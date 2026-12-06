<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/post_store.php';
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Strict']);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
function h($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function redirect_to($url) { header('Location: ' . $url); exit; }
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$passwordHash = getenv('NEURAL_ADMIN_PASSWORD_HASH') ?: '';
if (!empty($_SESSION['admin']) && (!$passwordHash || !hash_equals($_SESSION['auth_version'] ?? '', hash('sha256', $passwordHash)))) unset($_SESSION['admin'], $_SESSION['auth_version']);
$error = '';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) { http_response_code(403); exit('Invalid request. Refresh the page and try again.'); }
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        // Rate-limit attempts per client address, independently of the session cookie.
        $limitDir = sys_get_temp_dir() . '/neural-studio-' . hash('sha256', __DIR__);
        if (!is_dir($limitDir)) @mkdir($limitDir, 0700);
        if (!is_dir($limitDir) || is_link($limitDir) || (fileperms($limitDir) & 0077) || (function_exists('posix_geteuid') && fileowner($limitDir) !== posix_geteuid())) { http_response_code(503); exit('Sign in is temporarily unavailable.'); }
        $limitFile = $limitDir . '/' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $limit = fopen($limitFile, 'c+');
        if (!$limit || !flock($limit, LOCK_EX)) { http_response_code(503); exit('Sign in is temporarily unavailable.'); }
        $attempts = json_decode(stream_get_contents($limit), true) ?: [];
        $attempts = array_values(array_filter($attempts, fn($time) => is_int($time) && $time > time() - 900));
        if (count($attempts) >= 10) $error = 'Too many attempts. Please try again in 15 minutes.';
        elseif ($passwordHash && password_verify($_POST['password'] ?? '', $passwordHash)) {
            $attempts = []; session_regenerate_id(true); $_SESSION['admin'] = true; $_SESSION['auth_version'] = hash('sha256', $passwordHash); $_SESSION['csrf'] = bin2hex(random_bytes(32));
        } else { $attempts[] = time(); $error = 'Password not recognized. Please try again.'; }
        rewind($limit); ftruncate($limit, 0); fwrite($limit, json_encode($attempts)); fflush($limit); flock($limit, LOCK_UN); fclose($limit);
        if (!$error) redirect_to('admin.php');
    } elseif ($action === 'logout' && !empty($_SESSION['admin'])) {
        $_SESSION = []; session_destroy(); redirect_to('admin.php');
    } elseif (!empty($_SESSION['admin']) && $pdo) {
        try {
            ensure_post_metadata($pdo);
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            if ($action === 'save') {
                $title = trim($_POST['title'] ?? ''); $excerpt = trim($_POST['excerpt'] ?? ''); $category = trim($_POST['category'] ?? ''); $content = trim($_POST['content'] ?? '');
                $status = $_POST['status'] ?? 'draft';
                if (!$title || !$category || !in_array($status, ['draft', 'published'], true) || strlen($title) > 255 || strlen($category) > 100 || strlen($excerpt) > 2000 || strlen($content) > 200000) throw new RuntimeException('Please add a title and category, and keep fields within their limits.');
                $wasNew = !$id;
                $newImage = null;
                if (!empty($_FILES['cover']['name'])) {
                    if (!has_post_image($pdo)) throw new RuntimeException('The posts table needs an image_path column to store covers.');
                    $file = $_FILES['cover'];
                    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Choose an image smaller than 5 MB.');
                    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                    if (!isset($types[$mime]) || !getimagesize($file['tmp_name'])) throw new RuntimeException('Cover images must be JPG, PNG, or WebP.');
                    $dir = __DIR__ . '/uploads';
                    if (!is_dir($dir)) {
                        if (!mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('The uploads folder could not be created.');
                        chmod($dir, 0755);
                    }
                    $newImage = bin2hex(random_bytes(16)) . '.' . $types[$mime];
                    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $newImage)) throw new RuntimeException('The cover image could not be saved.');
                    chmod($dir . '/' . $newImage, 0644);
                }
                $pdo->beginTransaction();
                if ($id) {
                    $exists = $pdo->prepare('SELECT id FROM posts WHERE id = ?'); $exists->execute([$id]);
                    if (!$exists->fetch()) throw new RuntimeException('This story no longer exists.');
                    $stmt = $pdo->prepare('UPDATE posts SET title = ?, excerpt = ?, category = ?, content = ? WHERE id = ?'); $stmt->execute([$title, $excerpt, $category, $content, $id]);
                    if ($newImage) $pdo->prepare('UPDATE posts SET image_path = ? WHERE id = ?')->execute([$newImage, $id]);
                    elseif (!empty($_POST['remove_cover']) && has_post_image($pdo)) $pdo->prepare('UPDATE posts SET image_path = NULL WHERE id = ?')->execute([$id]);
                } else {
                    $stmt = $pdo->prepare('INSERT INTO posts (title, excerpt, category, content, created_at) VALUES (?, ?, ?, ?, ?)'); $stmt->execute([$title, $excerpt, $category, $content, date('Y-m-d H:i:s')]); $id = (int) $pdo->lastInsertId();
                    if ($newImage) $pdo->prepare('UPDATE posts SET image_path = ? WHERE id = ?')->execute([$newImage, $id]);
                }
                $pdo->prepare('DELETE FROM post_meta WHERE post_id = ?')->execute([$id]);
                $pdo->prepare('INSERT INTO post_meta (post_id, status) VALUES (?, ?)')->execute([$id, $status]);
                $pdo->commit(); $_SESSION['notice'] = $status === 'published' ? 'Story published.' : 'Draft saved.'; redirect_to('admin.php?view=editor&id=' . $id . '&saved=1' . ($wasNew ? '&from=new' : ''));
            } elseif (in_array($action, ['delete', 'duplicate', 'toggle'], true) && $id) {
                $stmt = $pdo->prepare("SELECT posts.*, COALESCE(post_meta.status, 'published') AS status FROM posts LEFT JOIN post_meta ON post_meta.post_id = posts.id WHERE posts.id = ?"); $stmt->execute([$id]); $post = $stmt->fetch();
                if (!$post) throw new RuntimeException('This story no longer exists.');
                $pdo->beginTransaction();
                if ($action === 'delete') {
                    $pdo->prepare('DELETE FROM post_meta WHERE post_id = ?')->execute([$id]); $pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]); $_SESSION['notice'] = 'Story deleted.';
                } elseif ($action === 'toggle') {
                    $pdo->prepare('DELETE FROM post_meta WHERE post_id = ?')->execute([$id]); $pdo->prepare('INSERT INTO post_meta (post_id, status) VALUES (?, ?)')->execute([$id, $post['status'] === 'published' ? 'draft' : 'published']); $_SESSION['notice'] = $post['status'] === 'published' ? 'Story moved to drafts.' : 'Story published.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO posts (title, excerpt, category, content, created_at) VALUES (?, ?, ?, ?, ?)'); $stmt->execute([substr($post['title'], 0, 245) . ' (copy)', $post['excerpt'], $post['category'], $post['content'], date('Y-m-d H:i:s')]); $newId = (int) $pdo->lastInsertId(); if (!empty($post['image_path'])) $pdo->prepare('UPDATE posts SET image_path = ? WHERE id = ?')->execute([$post['image_path'], $newId]); $pdo->prepare("INSERT INTO post_meta (post_id, status) VALUES (?, 'draft')")->execute([$newId]); $_SESSION['notice'] = 'A copy was saved as a draft.';
                }
                $pdo->commit(); redirect_to('admin.php' . ($action === 'duplicate' ? '?view=editor&id=' . $newId : ''));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (!empty($newImage) && is_file(__DIR__ . '/uploads/' . $newImage)) unlink(__DIR__ . '/uploads/' . $newImage);
            $error = $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'Could not save the change. Check the database configuration and try again.';
        }
    }
}
$loggedIn = !empty($_SESSION['admin']);
$posts = []; $editing = null; $editor = ($_GET['view'] ?? '') === 'editor';
if ($loggedIn && $pdo) {
    try {
        ensure_post_metadata($pdo);
        $posts = $pdo->query("SELECT posts.*, COALESCE(post_meta.status, 'published') AS status FROM posts LEFT JOIN post_meta ON post_meta.post_id = posts.id ORDER BY posts.created_at DESC, posts.id DESC")->fetchAll();
        if ($editor && isset($_GET['id'])) { foreach ($posts as $post) if ((string) $post['id'] === (string) $_GET['id']) $editing = $post; if (!$editing) { http_response_code(404); $error = 'Story not found.'; $editor = false; } }
    } catch (Throwable $e) { $error = 'The story database is unavailable. Check the database configuration and permissions.'; }
}
if ($error && ($_POST['action'] ?? '') === 'save') { $editor = true; $editing = array_merge($editing ?? [], ['id' => $_POST['id'] ?? '', 'title' => $_POST['title'] ?? '', 'excerpt' => $_POST['excerpt'] ?? '', 'category' => $_POST['category'] ?? '', 'content' => $_POST['content'] ?? '', 'status' => $_POST['status'] ?? 'draft']); }
$published = count(array_filter($posts, fn($p) => $p['status'] === 'published'));
$drafts = count($posts) - $published;
$categories = count(array_unique(array_filter(array_column($posts, 'category'))));
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0a0d0b"><title>Studio — Neural Ink</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/admin.css"><script src="assets/admin.js" defer></script></head><body>
<?php if (!$loggedIn): ?>
<main class="login-shell"><a class="brand" href="index.php"><span class="logo">✳</span> NEURAL<span>INK</span><small> / STUDIO</small></a><div class="login-card"><div class="label">YOUR CREATIVE SPACE</div><h1>Welcome back<span>.</span></h1><p>Sign in to manage your stories and shape what comes next.</p><?php if (!$passwordHash): ?><div class="alert">Set <code>NEURAL_ADMIN_PASSWORD_HASH</code> on the server to enable sign in. See the setup guide.</div><?php endif; ?><?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="login"><label for="password">Admin password</label><input id="password" name="password" type="password" autocomplete="current-password" required <?= !$passwordHash ? 'disabled' : '' ?>><button class="button primary full" <?= !$passwordHash ? 'disabled' : '' ?>>Sign in <span>↗</span></button></form><a class="back-link" href="index.php">← Back to the journal</a></div><div class="login-foot">NEURAL INK STUDIO &nbsp; / &nbsp; MADE FOR THE CURIOUS</div></main>
<?php else: ?>
<div class="layout"><aside class="sidebar"><a class="brand" href="admin.php"><span class="logo">✳</span> NEURAL<span>INK</span><small> / STUDIO</small></a><div class="side-title">WORKSPACE</div><nav><a class="side-link <?= !$editor ? 'active' : '' ?>" href="admin.php"><span>◈</span> Overview</a><a class="side-link" href="admin.php#stories"><span>▤</span> All stories <b><?= count($posts) ?></b></a><a class="side-link <?= $editor ? 'active' : '' ?>" href="admin.php?view=editor"><span>✎</span> Write a story</a></nav><div class="sidebar-bottom"><div class="small-orb">✳</div><strong>Good ideas start here.</strong><p>Your space to write, refine, and share.</p><a href="index.php" target="_blank" rel="noopener">View your journal ↗</a></div><form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="logout"><button class="logout">↪ &nbsp; Sign out</button></form></aside>
<main class="main"><header class="topbar"><div><span>YOUR WORKSPACE</span> <b>/</b> <?= $editor ? 'EDITOR' : 'OVERVIEW' ?></div><div class="top-right"><a href="index.php" target="_blank" rel="noopener">View journal ↗</a><span class="avatar">N</span></div></header><div class="content">
<?php if ($notice): ?><div class="alert success" role="status"><?= h($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?><?php if (!$pdo): ?><div class="alert error">The database is unavailable. Connect your database to manage stories.</div><?php endif; ?>
<?php if ($editor && $pdo): ?>
<div class="page-heading"><div><div class="label">THE WRITING DESK &nbsp; ✳</div><h1><?= $editing ? 'Edit your story' : 'A new idea starts here' ?><span>.</span></h1><p>Take your time. Great stories are made one thought at a time.</p></div><a href="admin.php" class="button secondary">← All stories</a></div>
<form method="post" enctype="multipart/form-data" class="editor-layout" id="editor-form"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>"><div class="editor-main"><div class="panel editor-panel"><div class="panel-heading"><div><h2>Story details</h2><p>The essentials for your next piece.</p></div><span class="panel-icon">✎</span></div><label for="title">Story title <span>*</span></label><input id="title" name="title" maxlength="255" required placeholder="Give your story a great title" value="<?= h($editing['title'] ?? '') ?>"><label for="excerpt">Short description <span class="optional">OPTIONAL</span></label><textarea id="excerpt" name="excerpt" maxlength="2000" rows="3" placeholder="A little introduction to draw readers in..."><?= h($editing['excerpt'] ?? '') ?></textarea><div class="field-note"><span>Appears on your story card.</span><span id="excerpt-count">0 / 2000</span></div><label for="content">Your story</label><textarea id="content" name="content" rows="16" maxlength="200000" placeholder="Start writing here... HTML formatting is supported."><?= h($editing['content'] ?? '') ?></textarea><div class="field-note"><span>Use paragraphs or HTML to format your story.</span><span id="word-count">0 words</span></div></div><div class="editor-tip">✳ &nbsp; Your unsaved changes are kept in this browser while you write.</div></div><aside class="editor-side"><div class="panel"><div class="panel-heading"><div><h2>Publishing</h2><p>You're in control.</p></div><span class="panel-icon">↗</span></div><label for="category">Topic <span>*</span></label><input id="category" name="category" maxlength="100" list="topics" required placeholder="e.g. Design" value="<?= h($editing['category'] ?? '') ?>"><datalist id="topics"><?php foreach (array_unique(array_column($posts, 'category')) as $topic): ?><option value="<?= h($topic) ?>"><?php endforeach; ?></datalist><label for="cover">Cover image <span class="optional">OPTIONAL</span></label><input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp"><p class="file-hint"><?= !empty($editing['image_path']) ? 'A cover is already set. Upload another to replace it.' : 'JPG, PNG, or WebP · up to 5 MB (server limits may be lower)' ?></p><?php if (!empty($editing['image_path'])): ?><label class="remove-cover"><input type="checkbox" name="remove_cover" value="1"> Remove current cover</label><?php endif; ?><label for="status">Visibility</label><select id="status" name="status"><option value="draft" <?= ($editing['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft — only you can see</option><option value="published" <?= ($editing['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published — visible to everyone</option></select><button type="submit" class="button primary full">Save story <span>↗</span></button><p class="micro">You can change visibility at any time.</p></div><div class="panel preview-card"><div class="label">STORY PREVIEW</div><div class="preview-art"><span>✳</span> YOUR NEXT IDEA</div><div class="preview-topic" id="preview-topic">YOUR TOPIC</div><h3 id="preview-title">Your story title will appear here</h3><p id="preview-excerpt">A short description brings your story to life.</p></div></aside></form>
<?php else: ?>
<div class="page-heading"><div><div class="label">YOUR CREATIVE HOME &nbsp; ✳</div><h1>Welcome to your studio<span>.</span></h1><p>Everything you need to bring your ideas to life, all in one place.</p></div><a class="button primary" href="admin.php?view=editor">＋ &nbsp; New story <span>↗</span></a></div>
<div class="stats"><div class="stat"><div class="stat-top">TOTAL STORIES <span>▤</span></div><strong><?= count($posts) ?></strong><p>Your ideas, all in one place</p></div><div class="stat"><div class="stat-top">PUBLISHED <span>↗</span></div><strong><?= $published ?></strong><p>Out in the world</p></div><div class="stat"><div class="stat-top">DRAFTS <span>✎</span></div><strong><?= $drafts ?></strong><p>Ideas in progress</p></div><div class="stat"><div class="stat-top">TOPICS <span>✳</span></div><strong><?= $categories ?></strong><p>Things you're exploring</p></div></div>
<div class="dashboard-grid"><section class="panel stories-panel" id="stories"><div class="panel-heading"><div><div class="label">YOUR LIBRARY &nbsp; ✳</div><h2>All stories<span>.</span></h2><p>Everything you've been working on.</p></div><a href="admin.php?view=editor" class="button secondary small">＋ New story</a></div><div class="table-controls"><label class="admin-search"><span>⌕</span><input type="search" id="story-search" placeholder="Search your stories" aria-label="Search your stories"></label><select id="status-filter" aria-label="Filter by status"><option value="all">All statuses</option><option value="published">Published</option><option value="draft">Draft</option></select></div><div class="table-wrap"><table><thead><tr><th>STORY</th><th>STATUS</th><th>TOPIC</th><th>DATE</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody><?php foreach ($posts as $post): ?><tr data-status="<?= h($post['status']) ?>" data-search="<?= h($post['title'] . ' ' . $post['category']) ?>"><td><a class="story-name" href="admin.php?view=editor&amp;id=<?= h($post['id']) ?>"><span class="story-icon">✳</span><span><strong><?= h($post['title']) ?></strong><small><?= h($post['excerpt'] ?: 'No description yet') ?></small></span></a></td><td><span class="badge <?= h($post['status']) ?>"><i></i><?= h(ucfirst($post['status'])) ?></span></td><td><?= h($post['category']) ?></td><td><?= h(date('M d, Y', strtotime($post['created_at']))) ?></td><td><details class="actions"><summary aria-label="Actions for <?= h($post['title']) ?>">•••</summary><div><a href="admin.php?view=editor&amp;id=<?= h($post['id']) ?>">Edit story</a><?php foreach (['toggle' => $post['status'] === 'published' ? 'Move to drafts' : 'Publish', 'duplicate' => 'Duplicate', 'delete' => 'Delete'] as $action => $text): ?><form method="post" <?= $action === 'delete' ? 'class="delete-form"' : '' ?>><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= h($post['id']) ?>"><button name="action" value="<?= h($action) ?>" class="<?= $action === 'delete' ? 'danger' : '' ?>"><?= h($text) ?></button></form><?php endforeach; ?></div></details></td></tr><?php endforeach; ?></tbody></table><div class="table-empty" id="table-empty" <?= $posts ? 'hidden' : '' ?>>No stories found. Start with a new idea.</div></div><div class="table-footer"><span id="story-count"><?= count($posts) ?> stories</span><span>YOUR STORIES, YOUR WAY &nbsp; ✳</span></div></section><aside class="dashboard-side"><div class="inspiration"><div class="label">A LITTLE REMINDER &nbsp; ✳</div><div class="inspiration-art">✳</div><h2>Make space<br>for good ideas<span>.</span></h2><p>Every great story starts with a thought worth sharing.</p><a href="admin.php?view=editor">Start writing ↗</a></div><div class="panel quick-panel"><div class="label">QUICK ACTIONS</div><a href="admin.php?view=editor"><span>✎</span><div><strong>Write a story</strong><small>Bring a new idea to life</small></div><b>↗</b></a><a href="index.php" target="_blank" rel="noopener"><span>◉</span><div><strong>Visit your journal</strong><small>See what your readers see</small></div><b>↗</b></a></div></aside></div>
<?php endif; ?>
<div class="footer">NEURAL INK STUDIO &nbsp; / &nbsp; MADE FOR THE CURIOUS <span>KEEP CREATING ✳</span></div></div></main></div>
<?php endif; ?></body></html>
