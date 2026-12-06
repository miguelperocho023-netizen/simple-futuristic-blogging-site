<?php
require_once 'db.php';
require_once 'post_store.php';
$preview = !$pdo || getenv('NEURAL_SEED_DEMO') === '1';
try {
    $posts = $pdo ? public_posts($pdo) : require 'sample_posts.php';
} catch (Throwable $e) {
    $posts = [];
}
function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function h_image($path) { return implode('/', array_map('rawurlencode', array_filter(explode('/', $path), fn($part) => $part !== '.' && $part !== '..'))); }
function post_date($value) { $timestamp = strtotime($value); return $timestamp ? date('M d, Y', $timestamp) : ''; }
$featured = $posts[0] ?? null;
$categories = array_values(array_unique(array_filter(array_column($posts, 'category'))));
$art = ['assets/earth.jpg', 'assets/circuit.jpg', 'assets/studio.jpg'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#080b10">
    <title>NEURAL INK — Ideas for what comes next</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body data-preview="<?= $preview ? 'true' : 'false' ?>">
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="#top" aria-label="Neural Ink home"><span class="brand-mark"><i></i><i></i><i></i></span><span>NEURAL<span class="brand-accent">INK</span><small>AN IDEAS JOURNAL</small></span></a>
        <div class="side-label">YOUR SPACE</div>
        <nav class="side-nav" aria-label="Main navigation">
            <a class="nav-item active" href="#top"><span class="nav-icon">◈</span> Discover <span class="nav-arrow">↗</span></a>
            <a class="nav-item" href="#stories"><span class="nav-icon">▤</span> The archive</a>
            <button class="nav-item" id="saved-toggle" type="button" aria-pressed="false"><span class="nav-icon">◇</span> Saved stories <span class="saved-count">0</span></button>
        </nav>
        <div class="side-label topics-label">EXPLORE TOPICS</div>
        <div class="topic-links">
            <?php foreach (array_slice($categories, 0, 4) as $category): ?>
            <button type="button" class="topic-link" data-topic="<?= e($category) ?>"><span>✳</span><?= e($category) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="side-bottom"><div class="side-orbit">✳</div><p>Stay curious.<br><strong>Keep exploring.</strong></p><span>INDEPENDENT THOUGHT<br>FOR A CHANGING WORLD</span></div>
    </aside>
    <main class="main" id="top">
        <header class="topbar"><div class="mobile-brand">✳ &nbsp; NEURAL<span>INK</span></div><div class="breadcrumb"><span>THE JOURNAL</span><b>/</b> DISCOVER</div><div class="top-actions"><button class="search-shortcut" type="button" aria-label="Search stories">⌕ <span>Search stories</span><kbd>/</kbd></button><button class="mobile-saved" type="button" aria-label="Show saved stories" aria-pressed="false">♡ <span class="mobile-saved-count">0</span></button><a href="admin.php" class="about-link">Admin <span>↗</span></a><a href="#about" class="about-link">About <span>↗</span></a></div></header>
        <div class="page-content">
            <section class="intro"><div><div class="eyebrow"><span class="live-dot"></span> AN INDEPENDENT JOURNAL FOR CURIOUS MINDS</div><h1>Ideas for <em>what's next.</em></h1><p>Thoughtful perspectives on technology, design, and the world we're becoming.</p></div><div class="intro-index"><span>EST. 2026</span><span>✳</span><span>ISSUE 001</span></div></section>
            <?php if ($preview): ?><div class="preview-notice">✳ &nbsp; You're exploring a preview collection. Connect your database to publish your own stories.</div><?php endif; ?>
            <?php if ($featured): ?>
            <section class="featured" aria-labelledby="featured-title">
                <div class="feature-image"<?= !empty($featured['image_path']) ? ' style="background-image: url(&quot;uploads/' . h_image($featured['image_path']) . '&quot;)"' : '' ?>></div><div class="feature-overlay"></div>
                <div class="feature-top"><span><span class="live-dot"></span> THE FEATURED STORY</span><span>01 / <?= str_pad((string) count($posts), 2, '0', STR_PAD_LEFT) ?></span></div>
                <div class="feature-content"><div class="feature-kicker"><?= e($featured['category']) ?> <span>✳</span> THE BIG PICTURE</div><h2 id="featured-title"><?= e($featured['title']) ?></h2><p><?= e($featured['excerpt']) ?></p><button class="feature-button read-post" data-id="<?= e($featured['id']) ?>" type="button">Read the story <span>↗</span></button></div>
                <div class="feature-bottom"><span>WORDS FOR THE CURIOUS</span><span><?= e(post_date($featured['created_at'])) ?> &nbsp; / &nbsp; NEURAL INK</span></div>
            </section>
            <?php endif; ?>
            <section class="stories-section" id="stories"><div class="section-heading"><div><div class="eyebrow muted">THE LATEST THINKING <span>✳</span></div><h2>Fresh from the journal<span>.</span></h2></div><span class="section-note">A LITTLE SOMETHING TO THINK ABOUT &nbsp; ↘</span></div>
                <div class="filter-row"><div class="filters" aria-label="Filter stories"><button type="button" class="filter active" data-filter="all">All stories</button><?php foreach ($categories as $category): ?><button type="button" class="filter" data-filter="<?= e($category) ?>"><?= e($category) ?></button><?php endforeach; ?></div><label class="search-box"><span>⌕</span><input id="search" type="search" placeholder="Search the journal" aria-label="Search the journal"><kbd>/</kbd></label></div>
                <div class="story-grid" id="story-grid">
                    <?php foreach ($posts as $index => $post): ?>
                    <article class="story-card" data-id="<?= e($post['id']) ?>" data-category="<?= e($post['category']) ?>" data-search="<?= e($post['title'] . ' ' . $post['excerpt'] . ' ' . $post['category']) ?>">
                        <button type="button" class="card-image read-post" data-id="<?= e($post['id']) ?>" aria-label="Read <?= e($post['title']) ?>" style="background-image: url('<?= !empty($post['image_path']) ? 'uploads/' . h_image($post['image_path']) : e($art[$index % count($art)]) ?>')"><span class="image-index">0<?= $index + 1 ?> / JOURNAL</span><span class="image-arrow">↗</span></button>
                        <div class="card-meta"><span><?= e($post['category']) ?></span><span><?= e(post_date($post['created_at'])) ?></span></div><button type="button" class="card-title read-post" data-id="<?= e($post['id']) ?>"><?= e($post['title']) ?></button><p><?= e($post['excerpt']) ?></p><div class="card-footer"><button type="button" class="text-link read-post" data-id="<?= e($post['id']) ?>">Read story <span>↗</span></button><button type="button" class="save-button" data-id="<?= e($post['id']) ?>" aria-label="Save <?= e($post['title']) ?>" aria-pressed="false">♡</button></div>
                    </article>
                    <?php endforeach; ?>
                </div><div id="empty-state" class="empty-state" hidden>No stories found. Try another search or topic.</div>
            </section>
            <footer id="about"><div><div class="footer-mark">✳</div><h2>For the endlessly curious<span>.</span></h2><p>Neural Ink is an independent journal exploring ideas that shape what's next.</p></div><div class="footer-meta">MADE FOR OPEN MINDS<br>© NEURAL INK 2026</div></footer>
        </div>
    </main>
</div>
<div class="reader-backdrop" id="reader-backdrop" hidden></div><aside class="reader" id="reader" role="dialog" aria-modal="true" aria-label="Story reader" aria-hidden="true"><div class="reader-bar"><span>✳ &nbsp; NEURAL INK / THE JOURNAL</span><button id="close-reader" type="button" aria-label="Close story">✕</button></div><div class="reader-body" id="reader-body" tabindex="-1"></div></aside>
</body>
</html>
