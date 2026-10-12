# LinguaLink

LinguaLink is a PHP + MySQL language-learning / language-partner web application.

## Project structure

- `index.php` — public landing page
- `login.php` — login page
- `register.php` — registration page
- `dashboard.php` — user dashboard
- `partners.php` / `smart_matching.php` — language partner features
- `chat.php` / `messages.php` — messaging features
- `config/db.php` — database connection
- `uploads/` — application upload storage

## Run locally with XAMPP/WAMP

1. Copy this folder into your web server directory (for example `htdocs`).
2. Create a MySQL/MariaDB database named `lingualink_db`.
3. Import your existing LinguaLink database schema/data into that database.
4. If needed, edit `.env` values or the local defaults in `config/db.php`.
5. Start Apache and MySQL.
6. Open `http://localhost/LinguaLink/` in your browser.

## GitHub

Push the contents of this folder to a GitHub repository. Do **not** commit a real `.env` file or production database passwords.

## Deployment

The included `Dockerfile` makes the project suitable for PHP hosting that supports Docker, including Render Web Services.

Set these environment variables in the hosting dashboard:

- `DB_HOST`
- `DB_PORT` (usually `3306`)
- `DB_USER`
- `DB_PASS`
- `DB_NAME`

You also need a reachable MySQL/MariaDB database and the **actual LinguaLink database schema**. The uploaded project did not include a `.sql` database dump, so this package does not invent one.

## Important

GitHub stores the source code; it does not execute PHP or provide the MySQL database. Use a PHP-capable host for the live application.

## Database

A database export is included at `database/lingualink_db.sql`. It contains the `lingualink_db` schema and application data. If this repository is public, remove private data or use a schema-only export. Never commit `.env` or database passwords.
