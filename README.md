# LatthGuard

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT license](https://img.shields.io/badge/license-MIT-ffc845)](LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[Türkçe](README.tr.md)

A self-hosted panel for stores that sell access to game accounts. Customers enter a key, get the account, and fetch the login code themselves, so nobody has to send login codes by hand at three in the morning.

![Home page: the customer enters a key](docs/images/home.jpg)

## How it works

1. The store adds an account: the game, its username and password, and the mailbox or 2FA secret its login code comes from.
2. It generates a key and sends it to the customer.
3. The customer enters the key, signs in to the game, and presses a button when it asks for a code. LatthGuard reads the newest code mail, or calculates the 2FA code, and shows only that code.

The customer never sees the mailbox or the 2FA secret. Steam and Epic Games mails that could hand over the account, such as a password reset, are skipped. Rockstar, EA and Ubisoft do not say in the mail what a code is for, so [limit the number of codes](#supported-logins) for those games.

## Features

### For customers

| Account and login code | Own games and gifts |
|---|---|
| ![Account details with the login code](docs/images/account.jpg) | ![The games of a customer and a free game to claim](docs/images/rewards.jpg) |

- **Open a game with a key.** No sign-up and no email address. The page shows the username, the password, the end date of the key and a note from the store, with copy buttons.
- **Get the login code at any hour.** Steam, Rockstar, EA, Ubisoft and Epic Games codes come from the account's mailbox. 2FA codes are calculated on the spot.
- **Games with two logins.** GTA V on Steam also wants Rockstar, and FC 25 wants EA. The page shows both accounts as two steps, each with its own code button.
- **Several games on one key.** The store can bind the game itself, or let the customer pick from the catalog.
- **Optional account.** A username and password keep all keys in one place. No email is asked for.
- **Gifts.** With the "buy 5, get 1 free" campaign, customers see their progress and claim the free game themselves.
- **Report a problem.** Ten ready-made problems, an urgency and a description go to the store together with the key and the game.
- Works on phones, in ten languages: English, Turkish, German, French, Spanish, Portuguese, Italian, Russian, Arabic and Chinese.

### For stores

| Panel | Generating keys |
|---|---|
| ![Store panel with sales figures](docs/images/panel.jpg) | ![Form for generating keys](docs/images/keys.jpg) |

**Accounts**

- Search for the game on Steam: the name, app ID and cover are filled in. A picture or short video of your own works too.
- Add a second login to a game that asks for one. For a game picked from Steam, the right platform is suggested.
- Choose where the code of each login comes from: email, a 2FA app such as Google Authenticator, both, or no code at all. The 2FA secret can be read from a picture of the QR code.
- Save a mailbox once and pick it for every account that uses it. A new password is entered in one place.
- Mark a game as open to everyone or as opening only with its own key, and leave a note for the customer.
- Download all accounts as JSON. The file contains the passwords in plain text, so keep it safe.

**Keys**

- Generate up to 1,000 keys at once, with your own prefix, and download them as a TXT file.
- Set the number of games (1 to 10), the lifetime, the wait between two codes and the most codes a login may give. The lifetime starts when the customer first uses the key.
- Search by key or game, and filter by active, unused, expired and disabled.
- Change a game, add another one, turn a key off, or reset its wait and code count. You also see the first and last use and the last IP address.

**Customers and sales**

- Dashboard with used keys, activity of the last 24 hours, best sellers, recent activity and a few suggestions.
- Problem reports with a status: new, in progress, solved.
- Five ready-made campaigns, and announcements you write yourself.

**Your own page**

![Store page with the key form, recent sales and games](docs/images/store.jpg)

- Key form, recent sales, featured games, reviews that you add, and a searchable catalog.
- Your own name, logo and page address, changed in the panel. WhatsApp, Discord, email and website links are shown here and next to the login code.
- Opens at `/your-store`, on a subdomain or on [your own domain](docs/custom-domain.md).

### For dealers

![Settings of a dealer: level, key quota and account access](docs/images/dealer.jpg)

Dealers sell the games of the main store under their own name. They apply with an invite code that works once. After the approval they have their own panel, store page, keys and customers.

- Choose which accounts a dealer can sell, and for how many keys each.
- Set a total key quota, or none.
- Bronze, silver and gold levels: give an account a lowest level, and it opens or closes as the level of a dealer changes.

### For the owner

- See all stores, with their key and customer counts. Turn off the panel of a store without breaking the keys it has sold.
- Look up the customers of a store and give them gift keys.
- Publish notices for stores, or for customers too.
- Add platforms. Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox and PlayStation are there from the start.
- Change every text of the site in the panel, choose which languages visitors can pick, and add new ones. Translate on the page, or download the language file and load it back. Updates keep your changes.
- Use your own name, logo and time zone, all from [`.env`](docs/configuration.md).

### API

Connect a shop or a Discord bot: list the games, generate a key, add a game to a key, and get account details, email codes and 2FA codes. The limits and waits are the same as on the site. Stores create their API keys in the panel and can limit them to one domain.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

See the [API documentation](docs/api.md).

### Security

- Account passwords, mailbox passwords and 2FA secrets are encrypted in the database. API keys are stored only as a hash.
- The panel has no password to steal: a six-digit code comes by email and expires after 3 minutes.
- Each store reaches only its own records. Tests open every page as a visitor, customer, store and dealer.
- Attempts on keys, logins and the API are limited.
- Fonts and scripts come from your own server, and a content security policy blocks foreign scripts.
- Every change is tested on PHP 8.3 and 8.4 with SQLite and MySQL, and scanned for leaked secrets and vulnerable dependencies.

## Supported logins

| Platform | Code by email | 2FA app |
|---|---|---|
| Steam | Yes, found by the username in the mail | No, its mobile app uses another kind of code |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Yes, found by the address the mail is sent to | Yes |
| Xbox, PlayStation and platforms you add | No | Yes |

![A game with two logins: Steam first, then EA with its own code](docs/images/two-logins.jpg)

Each of them can be the only login of a game or the second one. Many accounts can share one mailbox.

A Rockstar, EA or Ubisoft code can also confirm a new password or email address, and neither the mail nor the 2FA app tells the difference. Set "Most codes per login" when you generate keys for these games.

## Supported mailboxes

| Provider | How it connects |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | App password |
| GMX, Zoho, Web.de and [many more](docs/configuration.md#login-code-mailboxes) | Password or app password, depending on the provider |
| Your own domain | The mail server of common hosts is found automatically; others can be [added](docs/configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Sign-in on the page of Microsoft, after a [one-time setup](docs/configuration.md#outlook-and-hotmail) by the owner |
| Proton | Not supported |

IMAP must be turned on in the mailbox, except for Microsoft.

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

For the panel of a dealer, use `pixel@example.com`. To see a customer account with a gift, log in as `demo` with the password `demo-password`.

The demo accounts are invented, so no code arrives by email. The 2FA codes of Grand Theft Auto V (Steam and Rockstar) and EA SPORTS FC 25 (Steam and EA) work.

## Install it

The [installation guide](docs/installation.md) covers a normal server and Docker. In short, with Docker:

```bash
cp .env.example .env        # set APP_URL and DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
```

SQLite, MySQL and MariaDB are supported. No cron job or queue worker is needed.

| Command | What it does |
|---|---|
| `php artisan guard:install` | Asks for the settings, prepares the database and creates the main store |
| `php artisan guard:login-link <email>` | Prints a panel login link that works once, for 10 minutes |
| `php artisan guard:reencrypt` | Encrypts the stored passwords with a new `APP_KEY`. Put the old one in `APP_PREVIOUS_KEYS` first |

## Documentation

- [Installation](docs/installation.md): server, Docker, updates, backups
- [Configuration](docs/configuration.md): every setting in `.env`
- [Store domains](docs/custom-domain.md)
- [API](docs/api.md)
- [Contributing](CONTRIBUTING.md) and [security reports](SECURITY.md)

Built with Laravel 12, Tailwind CSS and Alpine.js. Ten languages are included, and the panel can add others; to ship one with the project, see [Texts and languages](CONTRIBUTING.md#texts-and-languages).

Found a bug or have an idea? [Open an issue](https://github.com/Latth/latth-guard/issues).

## Before you use it

LatthGuard is not affiliated with, or endorsed by, Valve, Rockstar Games or any other company. Steam and Steam Guard are trademarks of Valve Corporation.

Many platforms restrict sharing or selling accounts in their terms. Whether your use complies with those terms and with the law is your responsibility.

## License

[MIT](LICENSE)
