# Contributing

Bug reports, translations and pull requests are welcome. For a larger change, open an issue first so we can agree on the direction. Security problems go through [SECURITY.md](SECURITY.md), not through issues.

## Set up

```bash
composer setup                                        # dependencies, assets, guard:install
php artisan db:seed --class=DemoSeeder                # sample store, keys and customers
composer dev                                          # http://localhost:8000, with live assets
php artisan guard:login-link nova@example.com         # open the panel without a mail server
```

## Before a pull request

```bash
./vendor/bin/pint
composer test
npm run build
```

CI runs the same checks on PHP 8.3 and 8.4, with SQLite and MySQL.

- Add a test for every bug you fix and every rule you add.
- Business rules belong in `app/Services`, so the panel, the customer pages and the API behave the same.
- Avoid SQL that works on one database only.
- `CLAUDE.md` describes the structure of the code. It is written for coding assistants but is just as useful for people. Code comments are in Turkish; English ones are fine too.

## Texts and languages

English texts are written in the code: `__('Add account')`. The other languages are in `lang/<code>.json`, with the English text as the key. If you add or change a text, update these files; a test lists what is missing.

To add a language, for example German:

1. Copy `lang/tr.json` to `lang/de.json` and translate the values. Keep placeholders such as `:name`, and the `{0}`, `{1}` and `|` parts in texts with a number.
2. Copy `lang/tr/validation.php` to `lang/de/validation.php` and translate it.
3. Add `'de' => 'Deutsch'` to `locales` in `config/guard.php`.
4. Run `php artisan test --filter=LanguageTest`.
