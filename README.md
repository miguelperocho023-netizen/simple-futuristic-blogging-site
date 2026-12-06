<!-- coderabbit-ai-generated:v1 -->

# Neural Ink

Neural Ink is a futuristic blogging site and a small publishing studio built with PHP. Readers can explore a journal of ideas, while the admin can write and manage stories in one place.

## Features

- Responsive journal with topic filters, search, saved stories, and a focused reader.
- Password-protected admin studio with a dashboard and searchable story library.
- Create, edit, duplicate, publish, unpublish, and delete stories; drafts are hidden from the public journal and post API.
- Cover image uploads, a story card preview, and browser recovery for unsaved text.
- MySQL/MariaDB support and an optional SQLite database for local use.

## Requirements

- PHP 7.4 or later with PDO and either PDO SQLite or PDO MySQL.
- PHP's Fileinfo extension for cover uploads.
- MySQL/MariaDB if using the default database connection.

## Quick start with SQLite

Run these commands from the repository root in a Bash shell. The database is stored outside the web root. Demo stories are added once when the database is empty.

```bash
mkdir -p "$HOME/neural-ink-data"
export NEURAL_SQLITE_PATH="$HOME/neural-ink-data/stories.sqlite"
export NEURAL_SEED_DEMO=1

read -rs -p 'Choose an admin password: ' studio_password; printf '\n'
export NEURAL_ADMIN_PASSWORD_HASH="$(printf '%s' "$studio_password" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);')"
unset studio_password

php -S 127.0.0.1:8000
```

Open [the journal](http://127.0.0.1:8000/) or [the studio](http://127.0.0.1:8000/admin.php), and sign in with the password you chose. <!-- coderabbit-ai-generated:v1 -->

<!-- coderabbit-ai-generated-section:v1:093e1f163cce61c2519d7c14d4e879a42ca7a0428646f32f248c683f6373ee1f -->

There is no default admin password. Run the password step again in a new shell; entering the same password keeps your login password, and generating a new hash signs out existing studio sessions.

<!-- /coderabbit-ai-generated:v1 --> For a fresh journal without sample stories, omit `NEURAL_SEED_DEMO`; the preview banner is shown when this variable is set to `1`.

## Using MySQL or MariaDB

Create a `neural_blog` database and run [schema.sql](schema.sql) against it for a fresh installation. By default, the application connects to `localhost` as `root` with an empty password. Set `NEURAL_DB_HOST`, `NEURAL_DB_NAME`, `NEURAL_DB_USER`, and `NEURAL_DB_PASSWORD` for your database, and set `NEURAL_ADMIN_PASSWORD_HASH` before starting PHP. Leave `NEURAL_SQLITE_PATH` unset to use MySQL.

Existing posts remain published. The studio stores visibility in a separate `post_meta` table and creates it if needed. See [STUDIO_SETUP.md](STUDIO_SETUP.md) for database permissions, password setup, and deployment details.

## Storage and publishing

Cover uploads are stored in `uploads/`, which must be writable by the web server. JPG, PNG, and WebP images are supported up to 5 MB, subject to PHP upload limits. Back up both your database and the uploads directory. Browser recovery only stores unsaved text on the same device; save the story for durable storage.

Use HTTPS when deploying, keep credentials and SQLite files outside the public web root, and use a production web server instead of PHP's development server.
