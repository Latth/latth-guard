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
| `/create-key` | `account_id`, isteğe bağlı `end_date` (gün), `refresh_get_time` (iki kod arası saat), `prefix` | 201: `use_key`, `account_id`, `game`, `end_date` |
| `/attach-game` | `use_key`, `account_id` | `message`, `used_game` |
| `/account-details` | `use_key`, isteğe bağlı `account_id` | `status`, `store`, `account`, `key` |
| `/get-guard-code` | `use_key`, isteğe bağlı `account_id` | `code` (posta kutusu tarandığı için uzun sürebilir) |
| `/get-2fa-code` | `use_key`, isteğe bağlı `account_id` | `code` |

- `/account-details` içinde `status`, anahtara oyun bağlı değilse `no_game_attached`, bağlıysa `ok` olur. `key.games` bağlı oyunların tamamıdır. E-posta, e-posta şifresi ve 2FA gizli anahtarı hiçbir zaman dönmez.
- Birden çok oyunlu anahtarda `account_id` oyunu seçer; gönderilmezse ilk oyun kullanılır.
- Anahtarın süresi, hesap bilgisi veya kod ilk alındığında başlar.

## Hatalar

Hatalar `{"error": "..."}` biçimindedir. 422'de Laravel'in `message` ve `errors` alanları döner.

| Kod | Anlamı |
|---|---|
| 400 | Hesapta 2FA ayarlı değil |
| 401 | API anahtarı eksik, geçersiz veya kapalı |
| 403 | Lisans anahtarı kapalı ya da süresi dolmuş; üretim veya satış limiti dolmuş; alan adı izinli değil; mağaza erişimi kapalı |
| 404 | Lisans anahtarı, hesap veya guard kodu bulunamadı |
| 409 | Boş oyun hakkı yok, oyun zaten bağlı ya da henüz oyun bağlanmamış |
| 422 | Eksik veya geçersiz alan |
| 429 | Bekleme süresi dolmadı; `remaining_seconds` kalan süredir |
| 502 / 504 | Posta kutusu okunamadı / posta sunucusu yanıt vermiyor |
