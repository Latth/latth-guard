<div align="center">

<img src="public/favicon.svg" width="80" alt="">

# LatthGuard

**Sell access to game accounts without sending login codes by hand.**

Your customer enters a key, sees the account and gets the login code without asking you, at any hour.<br>It works with Steam, Rockstar, EA, Ubisoft and Epic Games, is free and open source, and runs on your own server.

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT license](https://img.shields.io/badge/license-MIT-ffc845)](LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

**English** · [Türkçe](docs/readme/README.tr.md) · [Deutsch](docs/readme/README.de.md) · [Français](docs/readme/README.fr.md) · [Español](docs/readme/README.es.md) · [Português](docs/readme/README.pt.md) · [Italiano](docs/readme/README.it.md) · [Русский](docs/readme/README.ru.md) · [العربية](docs/readme/README.ar.md) · [简体中文](docs/readme/README.zh.md)

[How it works](#how-it-works) · [Features](#features) · [Try it](#try-it-on-your-computer) · [Install](#install-it) · [Documentation](#documentation)

![Home page: the customer enters a key](docs/images/home.jpg)

</div>

## How it works

1. **You add an account:** the game, its username and password, and the mailbox or 2FA secret its login code comes from.
2. **You generate a key** and send it to your customer.
3. **Your customer enters the key,** signs in to the game and presses a button when the game asks for a code.

For a Steam account, it goes like this:

```mermaid
sequenceDiagram
    actor C as Customer
    participant L as LatthGuard
    participant M as Mailbox
    C->>L: Enters the key
    L-->>C: Username and password
    C->>L: Asks for the login code
    L->>M: Looks for the newest Steam Guard mail
    M-->>L: Mail with the code
    L-->>C: Only the code
```

The customer never sees the mailbox or the 2FA secret. Steam and Epic Games mails that could hand over the account, such as a password reset, are skipped. Rockstar, EA and Ubisoft do not say in the mail what a code is for, so [limit the number of codes](#which-logins-work) for those games.

## Who is it for?

| Role | What they can do |
|---|---|
| **Customer** | Open a game with a key, get login codes, collect gifts and report a problem |
| **Store** | Add accounts, generate keys, follow sales and reports, and have its own page |
| **Dealer** | Sell the games of your store under their own name, within the limits you set |
| **Owner** | Run the whole site: stores, dealers, notices, platforms and languages |

## Features

### For your customers

| Account page | Games and gifts |
|---|---|
| ![Account page with the cover, the note of the store, the username and the password](docs/images/account.jpg) | ![The games of a customer and a free game to claim](docs/images/rewards.jpg) |

- **No sign-up.** A key is enough to see the username, the password, the end date and your note.
- **Codes day and night.** Steam, Rockstar, EA, Ubisoft and Epic Games codes come from the mailbox of the account. 2FA codes are calculated on the spot.
- **Games with two logins.** GTA V on Steam also asks for a Rockstar account, and FC 25 for an EA account. The page shows both as numbered steps, each with its own code button.
- **Several games on one key.** You choose the games, or the customer picks them from your catalog.
- **Gifts.** With "buy 5, get 1 free", customers see how many games are left and claim the free one themselves.
- **Help with problems.** The customer picks a problem from a list and describes it. The report reaches you with the key and the game.
- **All keys in one place.** Customers who want to can open an account with a username and a password. No email is asked for.

### For your store

| Panel | Generating keys |
|---|---|
| ![Store panel with sales figures](docs/images/panel.jpg) | ![Form for generating keys](docs/images/keys.jpg) |

- **Accounts:** Search for a game on Steam, and its name and cover are filled in. Save a mailbox once and use it for many accounts.
- **Keys:** Generate up to 1,000 keys at once. You set the number of games, the lifetime, the wait between two codes and the most codes per login.
- **Sales:** See best sellers, recent activity and open reports on one page.
- **Your own page:** Your name, logo and contact links at `/your-store`, on a subdomain or on [your own domain](docs/custom-domain.md).
- **Four themes:** Plain, Stage, Arena and Showcase change the look of every page your customers see. Pick one in the panel, choose its accent colour, and let stores choose their own if you want.

![Store page with the key form, recent sales and games](docs/images/store.jpg)

<details>
<summary><b>All store features</b></summary>

**Accounts**

- Instead of the Steam cover, you can use your own picture or a short video.
- Add a second login to a game that asks for one. For a game picked from Steam, the right platform is suggested.
- The code of each login can come by email, from a 2FA app such as Google Authenticator, both ways or not at all. The 2FA secret can be read from a picture of the QR code.
- A game can be open to everyone or open only with its own key. You can leave a note for the customer.
- You can download all accounts as JSON. The file contains the passwords in plain text, so keep it safe.

**Keys**

- Put your own prefix in front of the keys and download them as a TXT file.
- A key can hold 1 to 10 games. Its lifetime starts when the customer first uses it.
- Search by key or game, and filter by active, unused, expired and disabled.
- Change a game, add another one, turn a key off, or reset its wait and code count. You also see the first and last use and the last IP address.

**Customers and sales**

- Each report has a status: new, in progress or solved.
- Turn on one of five ready-made campaigns, or write your own announcement.
- Your page shows recent sales, featured games, the reviews you add and a catalog with search.

</details>

### For your dealers

Dealers apply with an invite code that works once. After you approve them, they have their own panel, page, keys and customers. You decide:

- which accounts they can sell, and how many keys they can generate for each
- how many keys they can generate in total
- their level: bronze, silver or gold. An account can be reserved for a level and above.

![Settings of a dealer: level, key quota and account access](docs/images/dealer.jpg)

### For the owner of the site

- **Stores:** See every store with its keys and customers. You can turn off the panel of a store; the keys it has sold keep working.
- **Customers:** Look up the customers of a store and give them gift keys.
- **Notices:** Write to all stores, or to customers too.
- **Platforms:** Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox and PlayStation are ready. You can add others.
- **Look:** Set your own name, logo and time zone in [`.env`](docs/configuration.md).

### In ten languages

| The same page in three languages | Editing the texts in the panel |
|---|---|
| ![Home page on three phones, in German, Arabic and Chinese](docs/images/languages.jpg) | ![Panel page where the Spanish texts are edited](docs/images/texts.jpg) |

English, Turkish, German, French, Spanish, Portuguese, Italian, Russian, Arabic and Chinese are included. Arabic pages run from right to left. In the panel you can:

- change every text of the site
- choose which languages visitors can pick, and the one new visitors see
- add a language, and translate it on the page or in a file

Updates do not erase your changes.

## Try it on your computer

You need PHP 8.3 or newer, Composer and Node.js 22 or newer. You do not need a database server.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` asks a few questions. Enter your email and accept the suggested answers for the rest. Then look around:

| To see | Do this |
|---|---|
| The customer page | Open http://localhost:8000 and enter the key `NOVA-DEMO` |
| The panel of a store | Run `php artisan guard:login-link nova@example.com` and open the link |
| The panel of a dealer | The same command with `pixel@example.com` |
| The pages of the owner | The same command with the email you entered during the setup |
| A customer with a gift | Log in on the customer page as `demo` with the password `demo-password` |

The demo accounts are invented, so no code arrives by email. The 2FA codes of Grand Theft Auto V and EA SPORTS FC 25 work.

## Install it

LatthGuard runs on a normal server with PHP or with Docker. The [installation guide](docs/installation.md) explains both, step by step. In short, with Docker:

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

In `.env`, set `APP_URL` to the address people will open, and `DB_PASSWORD` to a new password. Then:

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

The last command prints a link that opens your panel. SQLite, MySQL and MariaDB are supported. You need no cron job or queue worker.

| Command | What it does |
|---|---|
| `php artisan guard:install` | Asks for the settings, prepares the database and creates the main store |
| `php artisan guard:login-link <email>` | Prints a link to log in to the panel. It works once, for 10 minutes |
| `php artisan guard:reencrypt` | Encrypts the saved passwords with a new `APP_KEY`. Put the old one in `APP_PREVIOUS_KEYS` first |

## Which logins work?

A game can have one login or two, such as Steam first and then EA. Many accounts can share one mailbox.

| Platform | Code by email | 2FA app |
|---|---|---|
| Steam | Yes, found by the username in the mail | No, the Steam app uses another kind of code |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Yes, found by the address the mail is sent to | Yes |
| Xbox, PlayStation and platforms you add | No | Yes |

![A game with two logins: Steam first, then EA with its own code](docs/images/two-logins.jpg)

**Good to know:** A Rockstar, EA or Ubisoft code can also confirm a new password or email address, and neither the mail nor the 2FA app tells the difference. Fill in "Most codes per login" when you generate keys for these games.

## Which mailboxes work?

| Provider | How it connects |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | With an app password |
| GMX, Zoho, Web.de and [many more](docs/configuration.md#login-code-mailboxes) | With the password or an app password, depending on the provider |
| Your own domain | The mail server of common hosts is found automatically. You can [add others](docs/configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | You sign in on the page of Microsoft. The owner [sets this up once](docs/configuration.md#outlook-and-hotmail) |
| Proton | Not supported |

IMAP must be turned on in the mailbox, except for Microsoft.

## API

Connect your shop or your Discord bot: list games, generate a key, add a game to a key, and get account details and login codes. Limits and waits are the same as on the site. You create an API key in the panel and can limit it to one domain.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

See the [API documentation](docs/api.md) for all requests.

## Security

- **Encrypted:** Account passwords, mailbox passwords and 2FA secrets are encrypted in the database. Of API keys, only a hash is stored.
- **No panel password:** A six-digit code comes by email and expires after 3 minutes.
- **Separate stores:** Each store reaches only its own records. Tests open every page as a visitor, customer, store and dealer.
- **Limited attempts:** Keys, logins and the API cannot be tried without end. Scripts from other sites are blocked.
- **Tested:** Every change runs on PHP 8.3 and 8.4 with SQLite and MySQL, and is checked for leaked secrets and vulnerable packages.

## Documentation

| Page | What is inside |
|---|---|
| [Installation](docs/installation.md) | Server, Docker, updates and backups |
| [Configuration](docs/configuration.md) | Every setting in `.env` |
| [Store domains](docs/custom-domain.md) | Subdomains and a store's own domain |
| [API](docs/api.md) | Requests and answers |
| [Contributing](CONTRIBUTING.md) | Development, tests and [adding a language](CONTRIBUTING.md#texts-and-languages) |
| [Security](SECURITY.md) | How to report a security problem |

LatthGuard is built with Laravel 12, Tailwind CSS and Alpine.js.

Found a bug or have an idea? [Open an issue](https://github.com/Latth/latth-guard/issues).

## Development team

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="docs/images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>Lead Developer</b>
<br>
Architecture, core product and new features
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="docs/images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>Security &amp; Maintenance Lead</b>
<br>
Security fixes, updates and ongoing maintenance
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## Before you use it

LatthGuard is not affiliated with, or endorsed by, Valve, Rockstar Games or any other company. Steam and Steam Guard are trademarks of Valve Corporation.

Many platforms restrict sharing or selling accounts in their terms. Whether your use complies with those terms and with the law is your responsibility.

## License

[MIT](LICENSE)
