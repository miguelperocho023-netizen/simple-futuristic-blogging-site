<?php
// MySQL remains the default. SQLite is an explicit option for local use.
$pdo = null;
$databaseError = null;
try {
    $sqlitePath = getenv('NEURAL_SQLITE_PATH');
    if ($sqlitePath) {
        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, excerpt TEXT NOT NULL, category TEXT NOT NULL, created_at TEXT NOT NULL, content TEXT NOT NULL, image_path TEXT)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS app_settings (setting_key TEXT PRIMARY KEY, setting_value TEXT NOT NULL)');
        if (getenv('NEURAL_SEED_DEMO') === '1' && !$pdo->query("SELECT 1 FROM app_settings WHERE setting_key = 'demo_seeded'")->fetchColumn()) {
            $insert = $pdo->prepare('INSERT INTO posts (title, excerpt, category, created_at, content) VALUES (?, ?, ?, ?, ?)');
            if ((int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn() === 0) {
                foreach (require __DIR__ . '/sample_posts.php' as $post) $insert->execute([$post['title'], $post['excerpt'], $post['category'], $post['created_at'], $post['content']]);
            }
            $pdo->exec("INSERT INTO app_settings (setting_key, setting_value) VALUES ('demo_seeded', '1')");
        }
    } else {
        $host = getenv('NEURAL_DB_HOST') ?: 'localhost';
        $db = getenv('NEURAL_DB_NAME') ?: 'neural_blog';
        $user = getenv('NEURAL_DB_USER') ?: 'root';
        $pass = getenv('NEURAL_DB_PASSWORD') ?: '';
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }
} catch (PDOException $e) {
    $pdo = null;
    $databaseError = true;
}
