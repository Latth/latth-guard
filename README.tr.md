# LatthGuard

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT lisansı](https://img.shields.io/badge/license-MIT-ffc845)](LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](README.md)

Oyun hesabı erişimi satan mağazalar için, kendi sunucunda çalışan bir panel. Müşteri anahtarını girer, hesabını alır ve giriş kodunu kendisi çeker. Gece üçte elle Steam Guard kodu göndermek gerekmez.

![Ana sayfa: müşteri anahtarını giriyor](docs/images/home.jpg)

## Nasıl çalışır?

1. Mağaza hesabı ekler: oyun, kullanıcı adı, şifre ve giriş kodunun geldiği posta kutusu ya da 2FA anahtarı.
2. Bir anahtar üretip müşteriye gönderir.
3. Müşteri anahtarı girer, oyuna giriş yapar, kod istenince düğmeye basar. LatthGuard en yeni Steam Guard postasını okur ya da 2FA kodunu hesaplar ve yalnızca o kodu gösterir.

Müşteri posta kutusunu da 2FA anahtarını da görmez. Şifre sıfırlama gibi hesabı ele geçirmeye yarayan postalar atlanır.

## Neler yapar?

**Müşteri için**

- Anahtarını girer, oyununu seçer, kullanıcı adını ve şifreyi görür
- Steam Guard kodunu hesabın posta kutusundan, Rockstar ve benzerlerinin 2FA kodunu doğrudan alır
- İsterse bütün anahtarlarını tek hesapta toplar; e-posta vermesi gerekmez
- Sorunu mağazaya bildirir

**Mağaza için**

- Şifreleri şifrelenmiş saklanan hesaplar; süresi, oyun sayısı ve kod bekleme süresi ayarlanan anahtarlar
- Kendi mağaza sayfası; istenirse alt alan adında ya da [kendi alan adında](docs/custom-domain.md)
- "5 al 1 hediye" gibi kampanyalar, yorumlar, sorun raporları ve satış rakamları
- Site ya da Discord botu için [API](docs/api.tr.md)

**Kurulumun sahibi için**

- Tek kurulumda birçok mağaza, kendi sınırları olan bayiler
- Mağazalara ve müşterilere bildirimler
- Türkçe ve İngilizce; tek dosyayla [yeni dil](CONTRIBUTING.md#texts-and-languages) eklenebilir

| Müşteri | Mağaza paneli |
|---|---|
| ![Giriş koduyla hesap sayfası](docs/images/account.jpg) | ![Mağaza paneli](docs/images/panel.jpg) |

## Dene

PHP 8.3+, Composer ve Node.js 22+ gerekir. Veritabanı için SQLite yeterli.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` birkaç soru sorar: e-postanı yaz, kalanlarda önerilen yanıtları kabul et. http://localhost:8000 adresini aç ve `NOVA-DEMO` anahtarını gir. Panele girmek için bağlantı al:

```bash
php artisan guard:login-link nova@example.com
```

Demo hesapları uydurma olduğu için onlara Steam Guard kodu gelmez. Grand Theft Auto V oyununun 2FA kodu çalışır.

## Kur

Normal sunucu ve Docker adımları [kurulum belgesinde](docs/installation.md) (İngilizce). Docker ile kısaca:

```bash
cp .env.example .env        # APP_URL ve DB_PASSWORD değerlerini yaz
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=sen@example.com
```

Arayüzün Türkçe açılması için `.env` dosyasında `APP_LOCALE=tr` yap.

Steam Guard kodu için hesabın posta kutusunda IMAP açık olmalı. Gmail, Yahoo, iCloud, Yandex, Mail.ru, GMX, Zoho ve daha birçoğu çalışır; kendi alan adın da olur. Çoğu uygulama şifresi ister. Outlook ve Hotmail, Microsoft'ta bir kez yapılan ayardan sonra çalışır. Proton çalışmaz. Ayrıntılar: [posta kutuları](docs/configuration.md#steam-guard-mailboxes) (İngilizce).

## Belgeler

- [Kurulum](docs/installation.md): sunucu, Docker, güncelleme, yedek
- [Yapılandırma](docs/configuration.md): `.env` içindeki bütün ayarlar
- [Mağaza alan adları](docs/custom-domain.md)
- [API](docs/api.tr.md) (Türkçe)
- [Katkı](CONTRIBUTING.md) ve [güvenlik bildirimi](SECURITY.md)

Laravel 12, Tailwind CSS ve Alpine.js ile yazıldı.

Hata mı buldun, fikrin mi var? [Issue aç](https://github.com/Latth/latth-guard/issues).

## Kullanmadan önce

LatthGuard'ın Valve, Rockstar Games ya da başka bir şirketle bağlantısı yoktur. Steam ve Steam Guard, Valve Corporation'ın ticari markalarıdır.

Birçok platform, hesap paylaşmayı ya da satmayı sözleşmesinde kısıtlar. Kullanımının bu sözleşmelere ve yasalara uygunluğu senin sorumluluğundadır.

## Lisans

[MIT](LICENSE)
