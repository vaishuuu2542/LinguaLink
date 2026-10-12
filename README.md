# LinguaLink

LinguaLink is a PHP + MySQL language-exchange and learning platform.

## Deployment

This repository contains the prepared LinguaLink application package and a Dockerfile for PHP/Apache deployment.

### Environment variables

Set these on the hosting provider:

- `DB_HOST`
- `DB_PORT` (usually `3306`)
- `DB_USER`
- `DB_PASS`
- `DB_NAME`

The application reads these variables from `config/db.php` inside the packaged project.

### Database

The SQL export is included inside `LinguaLink-GitHub-Ready.zip` at `database/lingualink_db.sql`. Import it into a reachable MySQL/MariaDB database before starting the application.

### Important

Keep this repository private while it contains the supplied database export and application data. Do not add a real `.env` file or database passwords to GitHub.

GitHub stores the source; the Dockerfile is used by a PHP-capable host such as Render to run the application.
