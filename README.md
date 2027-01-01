# LatthGuard

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT license](https://img.shields.io/badge/license-MIT-ffc845)](LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[Türkçe](README.tr.md)

A self-hosted panel for stores that sell access to game accounts. Customers enter a key, get the account, and fetch the login code themselves, so nobody has to send Steam Guard codes by hand at three in the morning.

![Home page: the customer enters a key](docs/images/home.jpg)

## How it works

1. The store adds an account: the game, its username and password, and the mailbox or 2FA secret its login code comes from.
2. It generates a key and sends it to the customer.
3. The customer enters the key, signs in to the game, and presses a button when it asks for a code. LatthGuard reads the newest Steam Guard mail, or calculates the 2FA code, and shows only that code.

The customer never sees the mailbox or the 2FA secret. Mails that could hand over the account, such as a password reset, are skipped.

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

`composer setup` asks a few questions: enter your email, and accept the suggested answers for the rest. Open http://localhost:8000 and enter the key `NOVA-DEMO`. For the panel, print a login link:

```bash
php artisan guard:login-link nova@example.com
```

The demo accounts are invented, so Steam Guard codes do not arrive there. The 2FA code of the game Grand Theft Auto V works.

## Install it

The [installation guide](docs/installation.md) covers a normal server and Docker. In short, with Docker:

```bash
cp .env.example .env        # set APP_URL and DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
```

For Steam Guard codes, the mailbox of the account must allow IMAP. Gmail, Yahoo, iCloud, Yandex, Mail.ru, GMX, Zoho and many others work, and so does your own domain. Most of them need an app password. Outlook, Hotmail and Proton do not work, because they do not accept a password over IMAP. See [mailboxes](docs/configuration.md#steam-guard-mailboxes).

## Documentation

- [Installation](docs/installation.md): server, Docker, updates, backups
- [Configuration](docs/configuration.md): every setting in `.env`
- [Store domains](docs/custom-domain.md)
- [API](docs/api.md)
- [Contributing](CONTRIBUTING.md) and [security reports](SECURITY.md)

Built with Laravel 12, Tailwind CSS and Alpine.js.

Found a bug or have an idea? [Open an issue](https://github.com/Latth/latth-guard/issues).

## Before you use it

LatthGuard is not affiliated with, or endorsed by, Valve, Rockstar Games or any other company. Steam and Steam Guard are trademarks of Valve Corporation.

Many platforms restrict sharing or selling accounts in their terms. Whether your use complies with those terms and with the law is your responsibility.

## License

[MIT](LICENSE)
