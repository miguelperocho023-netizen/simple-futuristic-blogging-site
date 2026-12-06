-- Run against a new MySQL/MariaDB database. Existing posts are left untouched.
CREATE TABLE IF NOT EXISTS posts (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    excerpt TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL,
    content MEDIUMTEXT NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_meta (
    post_id INT NOT NULL PRIMARY KEY,
    status VARCHAR(20) NOT NULL DEFAULT 'published'
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
