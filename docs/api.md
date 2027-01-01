# API

Generate keys and get login codes from your own site or bot.

Base URL: `https://guard.example.com/api`. Every request is a **POST** with a JSON body.

## Authentication

Create a key on the **API** page of the store panel. It is shown once; the database only keeps its SHA-256 hash. Send it in the header of every request:

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

- A key can only reach the accounts and license keys of its own store.
- If the key has an **allowed domain**, requests must come from that site (`Origin` or `Referer`, subdomains included). This limits use in a browser; a server can send any header. Leave it empty for servers and bots, and keep the key secret.
- At most 120 requests per minute.

## Endpoints

| Endpoint | Body | Response |
|---|---|---|
| `/auth` | | `store`, `accounts[]` (`id`, `title`, `otp_type`, `app_id`) |
| `/games` | | `games[]`: the games open to everyone |
| `/create-key` | `account_id`, optional `end_date` (days), `refresh_get_time` (hours between codes), `max_codes` (most codes per login), `prefix` | 201: `use_key`, `account_id`, `game`, `end_date` |
| `/attach-game` | `use_key`, `account_id` | `message`, `used_game` |
| `/account-details` | `use_key`, optional `account_id` | `status`, `store`, `account`, `key` |
| `/get-code` | `use_key`, optional `account_id`, `login` (`main` or `linked`), `type` (`email` or `totp`) | `code`, `login`, `type`, `codes_left` (`null` = no limit) |
| `/get-guard-code` | `use_key`, optional `account_id` | `code` of the first login that gets codes by email |
| `/get-2fa-code` | `use_key`, optional `account_id` | `code` of the first login with a 2FA app |

- In `/account-details`, `status` is `no_game_attached` when the key has no game and `ok` otherwise. `key.games` lists all games on the key. The mailbox, its password and the 2FA secret are never returned.
- `account.logins[]` lists the logins of the game: `id` (`main`, or `linked` for the account the game asks for on top, such as EA for a Steam game), `platform`, `username`, `password` and `codes` (`email`, `totp`, both or empty). The older fields `otp_type` and `has_rockstar` only tell whether there is an email code or a 2FA code.
- `/get-code` without `login` uses the main login, and without `type` the first entry of its `codes`. An email code is read from the mailbox, so it can take a while.
- When a key has several games, `account_id` picks one; without it the first game is used.
- The lifetime of a key starts when its account details or a code are first requested.

## Errors

Errors look like `{"error": "..."}`. A 422 response has Laravel's `message` and `errors` fields.

| Code | Meaning |
|---|---|
| 400 | This login has no code of this type |
| 401 | The API key is missing, wrong or turned off |
| 403 | The license key is disabled or expired, a generation, sales or code limit is reached, the domain is not allowed, or the store is turned off |
| 404 | The license key, the account, its second login or a code was not found |
| 409 | The key has no free slot, the game is already added, or no game is attached yet |
| 422 | A field is missing or wrong |
| 429 | The wait between codes is not over; `remaining_seconds` says how long is left |
| 502 / 504 | The mailbox could not be read / the mail server did not answer |
