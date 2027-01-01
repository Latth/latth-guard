# Installation

Two ways: directly on a server with PHP, or with Docker. Both use the same settings file, `.env`.

- [Without Docker](#without-docker)
- [With Docker](#with-docker)
- [First login](#first-login)
- [Before real customers](#before-real-customers)
- [Updating](#updating)
- [Backups](#backups)

## Without Docker

You need:

- PHP 8.3 or 8.4 with the extensions `curl`, `dom`, `fileinfo`, `iconv`, `mbstring`, `openssl`, `zip`, and `pdo_sqlite` or `pdo_mysql`
- [Composer](https://getcomposer.org) 2
- Node.js 22 or newer (only to build the CSS and JavaScript)
- nothing else for SQLite; for more than one busy store, MySQL 8 or MariaDB 10.6+

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
```

`composer setup` installs the packages, builds the assets and runs `php artisan guard:install`. The installer asks for the address, the language, the database and the administrator's email, then creates the tables and the first store. You can run it again at any time; it keeps the key and the existing records.

To look around first:

```bash
php artisan db:seed --class=DemoSeeder
php artisan serve
```

Open http://localhost:8000 and enter the key `NOVA-DEMO`. Do not add demo data to a real installation: its customer account has a known password.

### On a server

Install without the development packages and without questions:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan guard:install --no-interaction \
  --name="My Store" --url=https://guard.example.com --locale=en \
  --db=mysql --db-host=127.0.0.1 --db-port=3306 --db-database=latth_guard \
  --db-username=latth_guard --db-password="$DB_PASSWORD" \
  --email=you@example.com --store="My Store"
php artisan optimize
```

The web server user needs write access to `storage`, `bootstrap/cache` and, with SQLite, the `database` folder.

The web root is the `public` folder, never the project folder: `.env` would be readable. An nginx example:

```nginx
server {
    listen 443 ssl;
    server_name guard.example.com;

    ssl_certificate     /etc/letsencrypt/live/guard.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/guard.example.com/privkey.pem;

    root /var/www/latth-guard/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_read_timeout 60s;
        include fastcgi_params;
    }
}
```

No cron job or queue worker is needed.

## With Docker

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

In `.env`, set `APP_URL` to the address people will open and `DB_PASSWORD` to a new password. Then:

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com --store="My Store"
```

The application listens on port 8000; set `APP_PORT` in `.env` to change it. The first start writes `APP_KEY` into `.env`. Keep that file.

Put a reverse proxy with HTTPS in front of it, and set `TRUSTED_PROXIES` to the address the proxy connects from, so the application sees the real visitor address.

After changing `.env`, run `docker compose up -d --force-recreate app`.

## First login

The panel has no passwords: it emails a 6-digit code. Until a mail server is set up, print a link that works once, for 10 minutes:

```bash
php artisan guard:login-link you@example.com
```

With Docker, put `docker compose exec app` in front. Open the link and press **Open the panel**.

Then, in the panel:

1. **Accounts > Add account**: the game, its username and password, and where its login code comes from.
2. **Keys > Generate keys**: choose a game, or let the customer pick one.
3. Send the key to the customer. They enter it on the home page or on your store page, `/your-store`.

## Before real customers

- Set up [mail](configuration.md#mail) and log in once with a code.
- Use an `https://` address in `APP_URL`.
- Check that `APP_ENV=production` and `APP_DEBUG=false`.
- For accounts whose code comes by email, try the code button once with a real mailbox. See [Login code mailboxes](configuration.md#login-code-mailboxes).

## Updating

Make a backup first.

```bash
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
```

With Docker: `git pull && docker compose up -d --build`. Migrations run on start.

## Backups

Back up the database and the key, and keep them apart:

- the database (`database/database.sqlite`, or a MySQL/MariaDB dump)
- `APP_KEY` from `.env`

The logos of the stores are in `storage/app/private/logos` (with Docker, in the `storage` volume).

Account passwords and 2FA keys are encrypted with `APP_KEY`. Without it, a database backup cannot be used.
