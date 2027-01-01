# API

Kendi sitenizden veya botunuzdan anahtar üretin, giriş kodu alın.

Temel adres: `https://guard.example.com/api`. Her istek **POST**'tur ve gövdesi JSON'dur.

## Kimlik doğrulama

Panelde **API** sayfasından anahtar oluşturun. Anahtar yalnızca bir kez gösterilir; veritabanında SHA-256 özeti tutulur. Her istekte başlıkta gönderin:

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

- Anahtar yalnızca kendi mağazasının hesaplarına ve lisans anahtarlarına erişir.
- **İzinli alan adı** verilmişse istek o siteden gelmelidir (`Origin` ya da `Referer`; alt alan adları dahil). Bu kontrol tarayıcıdaki kullanımı sınırlar, sunucudan gelen istekte başlık taklit edilebilir. Sunucu ve botlarda boş bırakın, anahtarı gizli tutun.
- Dakikada en fazla 120 istek.

## Uç noktalar

| Uç nokta | Gövde | Yanıt |
|---|---|---|
| `/auth` | | `store`, `accounts[]` (`id`, `title`, `otp_type`, `app_id`) |
| `/games` | | `games[]`: herkese açık oyunlar |
| `/create-key` | `account_id`, isteğe bağlı `end_date` (gün), `refresh_get_time` (iki kod arası saat), `max_codes` (giriş başına en fazla kod), `prefix` | 201: `use_key`, `account_id`, `game`, `end_date` |
| `/attach-game` | `use_key`, `account_id` | `message`, `used_game` |
| `/account-details` | `use_key`, isteğe bağlı `account_id` | `status`, `store`, `account`, `key` |
| `/get-code` | `use_key`, isteğe bağlı `account_id`, `login` (`main` ya da `linked`), `type` (`email` ya da `totp`) | `code`, `login`, `type`, `codes_left` (`null` = sınırsız) |
| `/get-guard-code` | `use_key`, isteğe bağlı `account_id` | `code`: kodu e-postayla gelen ilk giriş |
| `/get-2fa-code` | `use_key`, isteğe bağlı `account_id` | `code`: 2FA uygulaması olan ilk giriş |

- `/account-details` içinde `status`, anahtara oyun bağlı değilse `no_game_attached`, bağlıysa `ok` olur. `key.games` bağlı oyunların tamamıdır. Posta kutusu, şifresi ve 2FA gizli anahtarı hiçbir zaman dönmez.
- `account.logins[]` oyunun girişleridir: `id` (`main` ya da oyunun ayrıca istediği hesap için `linked`, örneğin Steam oyununda EA), `platform`, `username`, `password` ve `codes` (`email`, `totp`, ikisi ya da boş). Eski `otp_type` ve `has_rockstar` alanları yalnızca e-posta ya da 2FA kodu olup olmadığını söyler.
- `/get-code`, `login` verilmezse ana girişi, `type` verilmezse o girişin `codes` listesindeki ilkini kullanır. E-posta kodu posta kutusundan okunduğu için uzun sürebilir.
- Birden çok oyunlu anahtarda `account_id` oyunu seçer; gönderilmezse ilk oyun kullanılır.
- Anahtarın süresi, hesap bilgisi veya kod ilk alındığında başlar.

## Hatalar

Hatalar `{"error": "..."}` biçimindedir. 422'de Laravel'in `message` ve `errors` alanları döner.

| Kod | Anlamı |
|---|---|
| 400 | Bu girişte bu türden kod yok |
| 401 | API anahtarı eksik, geçersiz veya kapalı |
| 403 | Lisans anahtarı kapalı ya da süresi dolmuş; üretim, satış veya kod limiti dolmuş; alan adı izinli değil; mağaza erişimi kapalı |
| 404 | Lisans anahtarı, hesap, ikinci giriş veya kod bulunamadı |
| 409 | Boş oyun hakkı yok, oyun zaten bağlı ya da henüz oyun bağlanmamış |
| 422 | Eksik veya geçersiz alan |
| 429 | Bekleme süresi dolmadı; `remaining_seconds` kalan süredir |
| 502 / 504 | Posta kutusu okunamadı / posta sunucusu yanıt vermiyor |
