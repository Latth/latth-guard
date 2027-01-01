# Configuration

All settings are in the `.env` file. After a change, run `php artisan optimize` (with Docker: `docker compose up -d --force-recreate app`).

## General

| Setting | Default | What it does |
|---|---|---|
| `APP_NAME` | `LatthGuard` | Name in the header, page titles and mails |
| `APP_URL` | `http://localhost:8000` | Address people open. Also used in links in the panel |
| `APP_LOCALE` | `en` | Language for new visitors: `en` or `tr`. Everyone can switch |
| `APP_TIMEZONE` | `UTC` | Time zone of the dates on the pages, for example `Europe/Istanbul` |
| `APP_KEY` | written by the installer | Encrypts account passwords and 2FA keys. Never change it by hand |
| `APP_DEBUG` | `false` | Shows error details to visitors. Only for development |

## Appearance

| Setting | Default | What it does |
|---|---|---|
| `GUARD_LOGO_URL` | empty | Address of your logo. Empty: the built-in logo with `APP_NAME` |
| `GUARD_FOOTER_URL` | empty | Link on the name in the footer |

Colours are at the top of `resources/css/app.css`. Run `npm run build` after changing them.

## Database

| Setting | Default | What it does |
|---|---|---|
| `DB_CONNECTION` | `sqlite` | `sqlite`, `mysql` or `mariadb` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | | For MySQL and MariaDB. With Docker only `DB_PASSWORD` is used |

## Mail

Panel login codes go out by mail. With the default, `MAIL_MAILER=log`, nothing is sent: the mail is written to `storage/logs/mail.log`.

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=guard@example.com
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=guard@example.com
```

Use port 465 with `MAIL_SCHEME=smtps` if your provider asks for it. If a mail does not arrive, look in `storage/logs`.

## Panel login

| Setting | Default | What it does |
|---|---|---|
| `GUARD_LOGIN_CODE_MINUTES` | `3` | How long a login code works |
| `SESSION_LIFETIME` | `120` | Minutes without activity before the panel logs out |

## Steam Guard mailboxes

For accounts with "Code sent by email", the application opens the account's mailbox over IMAP and reads the newest Steam Guard mail. IMAP must be turned on at the mail provider.

| Setting | Default | What it does |
|---|---|---|
| `GUARD_IMAP_HOSTS` | empty | Extra mail servers, used before the built-in list: `example.com=imap.example.com,foo.net=mail.foo.net` |
| `GUARD_MAILBOX_WINDOW_MINUTES` | `15` | Older mails are ignored |
| `GUARD_MAILBOX_TIMEOUT` | `20` | Seconds to wait for the mail server |
| `GUARD_MAILBOX_VALIDATE_CERT` | `true` | Turn off only for your own server with a self-signed certificate |

These work without any setting:

- **International:** Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Rambler, GMX, mail.com, Zoho, Fastmail, Mailbox.org, Posteo, Firstmail, NotLetters
- **Local:** Web.de, T-Online, Seznam, WP, O2, Onet, Interia, Orange, Free, La Poste, Libero, Ukr.net, Comcast, QQ, Naver
- **Your own domain** at Google Workspace, Yandex 360, Mail.ru, Zoho, iCloud, Fastmail, Hostinger, Titan, Namecheap Private Email, GoDaddy, IONOS, OVH, Migadu or Mailbox.org. The provider is found from the MX record of the domain.

For any other domain `mail.<domain>` is tried. The list is in `app/Utils/MailServer.php`.

Most of these providers want an app password, not the normal one. Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru and Fastmail always do.

**Outlook, Hotmail, Microsoft 365 and Proton do not work.** They do not accept a password over IMAP. The account form refuses them when the login code comes by email.

## Domains and proxies

| Setting | Default | What it does |
|---|---|---|
| `MAIN_DOMAIN` | host in `APP_URL` | Store pages also open on `{store}.MAIN_DOMAIN`. See [custom-domain.md](custom-domain.md) |
| `TRUSTED_PROXIES` | empty | Addresses of your reverse proxy, comma separated |

Without `TRUSTED_PROXIES`, everybody behind a proxy seems to come from one address, and limits on attempts hit all visitors together. Do not use `*` unless the application can only be reached through the proxy: visitors could then fake their address.
