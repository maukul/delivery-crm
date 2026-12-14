# delivery-crm

Laravel 13 application running on PHP 8.4, PostgreSQL 17 and Redis.

## Requirements

- Docker (Docker Desktop or a compatible engine)
- PHP 8.4+ and Composer on the host, for the first `composer install` only

## Local setup

```bash
git clone git@github.com:maukul/delivery-crm.git
cd delivery-crm
composer install
cp .env.example .env
vendor/bin/sail up -d --wait
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan migrate
vendor/bin/sail npm install
vendor/bin/sail npm run dev
```

The application is available at http://localhost.

`vendor/bin/sail artisan db:seed` adds a test user and the initial dictionary data.

Tip: add `alias sail='vendor/bin/sail'` to your shell profile.

If ports 80, 5173, 5432, 6379, 1025 or 8025 are already taken, set `APP_PORT`, `VITE_PORT`, `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT`, `FORWARD_MAILPIT_PORT` and `FORWARD_MAILPIT_DASHBOARD_PORT` in `.env` before `sail up`.

## Services

| Service | Address |
|---|---|
| Application | http://localhost |
| Queue dashboard (Horizon) | http://localhost/horizon |
| Mail catcher (Mailpit) | http://localhost:8025 |
| PostgreSQL | `localhost:5432`, user `sail`, password `password` |
| Redis | `localhost:6379` |

Queue workers: `vendor/bin/sail artisan horizon`.

## Tests and code quality

```bash
vendor/bin/sail test                 # full suite on the PostgreSQL "testing" database
vendor/bin/sail test --parallel      # same, in parallel
vendor/bin/sail pint                 # fix code style
vendor/bin/sail php vendor/bin/phpstan analyse
```

Running `php artisan test` directly on the host also works when PostgreSQL 17 and Redis listen on `127.0.0.1`: set `DB_HOST=127.0.0.1` and `REDIS_HOST=127.0.0.1` in the environment.

Search performance checks are excluded from the default run: `vendor/bin/sail test --group=performance`.

## Initial data in other environments

The initial dictionary data (currencies, services, delivery and cargo types) may be loaded in any environment, production included. Records that already exist, active or in the trash, are left as they are, so the command is safe to run again:

```bash
php artisan db:seed --class="Database\\Seeders\\DictionariesSeeder" --force
```

## Commits

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/); versions and the changelog are produced by release-please.
