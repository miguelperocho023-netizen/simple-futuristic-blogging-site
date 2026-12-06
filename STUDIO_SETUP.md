<!-- coderabbit-ai-generated:v1 -->

# Neural Ink Studio setup

The studio lives at `/admin.php`. It manages the same `posts` table used by the journal. Existing stories remain published; the separate `post_meta` table records draft status. Drafts are hidden from the public journal and its post API.

## Database

The default connection is MySQL/MariaDB database `neural_blog` on `localhost`, with user `root` and an empty password, matching the original local setup. For a fresh database, create the database and run `schema.sql` against it. Configure `NEURAL_DB_HOST`, `NEURAL_DB_NAME`, `NEURAL_DB_USER`, and `NEURAL_DB_PASSWORD` in the web server environment as needed. The database user needs read and write access to `posts` and `post_meta`, including permission to create `post_meta` on first use. The original `posts` table needs an auto-incrementing `id` and the existing title, excerpt, category, content, and created_at columns. Cover uploads also need an `image_path` column.

For local testing, set `NEURAL_SQLITE_PATH` to an absolute, writable SQLite file path **outside the web root** and install PHP's PDO SQLite extension. The application creates the local tables. Set `NEURAL_SEED_DEMO=1` to add example stories once to an empty SQLite database. Back up the SQLite file or MySQL database to retain your stories.

## Admin access

Set `NEURAL_ADMIN_PASSWORD_HASH` in the PHP server's environment to a PHP `password_hash` value. Generate one locally with:

```bash
read -rs -p 'Choose an admin password: ' studio_password; printf '\n'
printf '%s' "$studio_password" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
unset studio_password
```

Copy the resulting hash into the server environment as `NEURAL_ADMIN_PASSWORD_HASH`, then restart the server. Quote it as a literal if using a shell, because the hash contains dollar signs. There is no default admin password. Changing the configured hash invalidates existing studio sessions. Use HTTPS for a deployed site and keep the database, environment configuration, and credentials outside the public web root.

The web server must be able to write to `uploads/` for covers. JPG, PNG, and WebP are accepted up to 5 MB, subject to PHP's `upload_max_filesize` and `post_max_size` settings. Cover files are retained when a story is deleted or its cover is replaced because another story may use the same file.

The editor offers browser-based recovery of unsaved text on the same device. Save the story to the database for durable storage; browser recovery does not include uploaded files.
