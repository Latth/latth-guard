# LatthGuard

[Türkçe](README.tr.md)

A self-hosted panel for stores that sell access to game accounts. Customers enter a key, get the account, and fetch the login code themselves, so nobody has to send Steam Guard codes by hand at three in the morning.

![Home page: the customer enters a key](docs/images/home.jpg)

## What it does

**For customers**

- Enter a key, pick a game, see the username and password
- Get the Steam Guard code from the account's mailbox, or a 2FA code for Rockstar and others
- Keep all keys in one optional account, without giving an email address
- Report a problem to the store

**For stores**

- Accounts with encrypted passwords, and keys with an end date, a number of games and a wait between codes
- Own store page, also on a subdomain or [own domain](docs/custom-domain.md)
- Campaigns such as "buy 5, get 1 free", reviews, problem reports and sales figures
- [API](docs/api.md) for a shop or a Discord bot

**For the owner of the installation**

- Many stores in one installation, and dealers with their own limits
- Notices for stores and customers
- English and Turkish; [more languages](CONTRIBUTING.md#texts-and-languages) can be added with one file

| Customer | Store panel |
|---|---|
| ![Account details with the login code](docs/images/account.jpg) | ![Store panel](docs/images/panel.jpg) |

## Try it

You need PHP 8.3+, Composer and Node.js 22+. SQLite is enough.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

Open http://localhost:8000 and enter the key `NOVA-DEMO`. For the panel, print a login link:

```bash
php artisan guard:login-link nova@example.com
```

## Install it

The [installation guide](docs/installation.md) covers a normal server and Docker. In short, with Docker:

```bash
cp .env.example .env        # set APP_URL and DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
```

## Documentation

- [Installation](docs/installation.md): server, Docker, updates, backups
- [Configuration](docs/configuration.md): every setting in `.env`
- [Store domains](docs/custom-domain.md)
- [API](docs/api.md)
- [Contributing](CONTRIBUTING.md) and [security reports](SECURITY.md)

Built with Laravel 12, Tailwind CSS and Alpine.js.

## Before you use it

LatthGuard is not affiliated with, or endorsed by, Valve, Rockstar Games or any other company. Steam and Steam Guard are trademarks of Valve Corporation.

Many platforms restrict sharing or selling accounts in their terms. Whether your use complies with those terms and with the law is your responsibility.

## License

[MIT](LICENSE)
