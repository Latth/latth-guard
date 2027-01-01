# Security

LatthGuard stores game account passwords, so reports are welcome and taken seriously.

## Report a problem

Please do not open a public issue. Use **Security > Report a vulnerability** on the GitHub page of this repository. Only the maintainers can see the report.

Useful details:

- what an attacker can do, and with which role (visitor, customer, dealer, store, super admin, API key)
- the steps or a request that shows it
- the version or commit you tested

Test on your own installation only, never on somebody else's. `php artisan guard:install --demo` gives you one with sample data.

Fixes go into the latest version. Older versions are not maintained.

## Running it safely

- Use HTTPS, and keep `APP_DEBUG=false` and `APP_ENV=production`.
- Back up `APP_KEY` from `.env` apart from the database. It encrypts the account passwords; anyone who has both can read them.
- Set `TRUSTED_PROXIES` to the address of your own proxy, not `*`, unless the application can only be reached through it.
- Leave `GUARD_MAILBOX_VALIDATE_CERT` on.
- Use an app password for mailboxes where the provider offers one.
