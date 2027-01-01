# LatthGuard

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT lisansı](https://img.shields.io/badge/license-MIT-ffc845)](LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](README.md)

Oyun hesabı erişimi satan mağazalar için, kendi sunucunda çalışan bir panel. Müşteri anahtarını girer, hesabını alır ve giriş kodunu kendisi çeker. Gece üçte elle giriş kodu göndermek gerekmez.

![Ana sayfa: müşteri anahtarını giriyor](docs/images/home.jpg)

## Nasıl çalışır?

1. Mağaza hesabı ekler: oyun, kullanıcı adı, şifre ve giriş kodunun geldiği posta kutusu ya da 2FA anahtarı.
2. Bir anahtar üretip müşteriye gönderir.
3. Müşteri anahtarı girer, oyuna giriş yapar, kod istenince düğmeye basar. LatthGuard en yeni kod postasını okur ya da 2FA kodunu hesaplar ve yalnızca o kodu gösterir.

Müşteri posta kutusunu da 2FA anahtarını da görmez. Steam ve Epic Games'in şifre sıfırlama gibi hesabı ele geçirmeye yarayan postaları atlanır. Rockstar, EA ve Ubisoft kodun ne için olduğunu postada yazmaz; bu oyunlarda [kod sayısını sınırla](#desteklenen-girişler).

## Özellikler

### Müşteri için

| Hesap ve giriş kodu | Oyunlarım ve hediyeler |
|---|---|
| ![Giriş koduyla hesap sayfası](docs/images/account.jpg) | ![Müşterinin oyunları ve alınmayı bekleyen hediye](docs/images/rewards.jpg) |

- **Anahtarla oyunu açar.** Üyelik ya da e-posta gerekmez. Sayfada kullanıcı adı, şifre, anahtarın bitiş tarihi ve mağazanın notu görünür; bilgiler tek tuşla kopyalanır.
- **Giriş kodunu günün her saati alır.** Steam, Rockstar, EA, Ubisoft ve Epic Games kodları hesabın posta kutusundan gelir. 2FA kodları anında hesaplanır.
- **İki girişli oyunlar.** Steam'deki GTA V ayrıca Rockstar, FC 25 ise EA hesabı ister. Sayfa iki hesabı iki adım olarak gösterir; her adımın kendi kod düğmesi vardır.
- **Tek anahtarda birden çok oyun.** Oyunu mağaza kendisi bağlar ya da müşteri katalogdan seçer.
- **İsteğe bağlı hesap.** Kullanıcı adı ve şifreyle bütün anahtarlar tek yerde durur. E-posta istenmez.
- **Hediyeler.** "5 al 1 hediye" kampanyasında müşteri kaç oyun kaldığını görür ve hediyesini kendisi alır.
- **Sorun bildirme.** On hazır sorundan birini, aciliyeti ve açıklamayı seçip yazar. Rapor, anahtar ve oyun bilgisiyle mağazaya gider.
- Telefonda da çalışır. On dilde hazır gelir: Türkçe, İngilizce, Almanca, Fransızca, İspanyolca, Portekizce, İtalyanca, Rusça, Arapça ve Çince.

### Mağaza için

| Panel | Anahtar üretme |
|---|---|
| ![Satış rakamlarıyla mağaza paneli](docs/images/panel.jpg) | ![Anahtar üretme formu](docs/images/keys.jpg) |

**Hesaplar**

- Oyunu Steam'de ara: adı, uygulama numarası ve kapağı kendiliğinden dolar. Kendi resmini ya da kısa videonu da kullanabilirsin.
- İkinci hesap isteyen oyuna ikinci girişi ekle. Steam'den seçilen oyunda doğru platform önerilir.
- Her girişin kodunun nereden geleceğini seç: e-posta, Google Authenticator gibi bir 2FA uygulaması, ikisi birden ya da kodsuz. 2FA anahtarı QR kodunun resminden okunabilir.
- Posta kutusunu bir kez kaydet, onu kullanan her hesapta listeden seç. Şifre değişince tek yerde güncellersin.
- Oyunu herkese aç ya da yalnızca kendi anahtarıyla açılsın; müşteriye not bırak.
- Bütün hesapları JSON olarak indir. Dosyada şifreler açık yazar, güvenli bir yerde sakla.

**Anahtarlar**

- Tek seferde 1.000 anahtara kadar üret, başına kendi ön ekini koy, TXT olarak indir.
- Oyun sayısını (1-10), süreyi, iki kod arasındaki beklemeyi ve giriş başına en fazla kod sayısını ayarla. Süre, müşteri anahtarı ilk kullandığında başlar.
- Anahtara ya da oyuna göre ara; etkin, kullanılmamış, süresi dolmuş ve kapalı olanları süz.
- Oyunu değiştir, yeni oyun ekle, anahtarı kapat ya da beklemeyi ve kod sayısını sıfırla. İlk ve son kullanımı, son IP adresini de görürsün.

**Müşteriler ve satış**

- Kullanılan anahtarlar, son 24 saatin hareketi, çok satanlar, son işlemler ve birkaç öneriyle panel özeti.
- Durumu takip edilen sorun raporları: yeni, işlemde, çözüldü.
- Beş hazır kampanya ve kendi yazdığın duyurular.

**Kendi sayfan**

![Anahtar formu, son satışlar ve oyunlarla mağaza sayfası](docs/images/store.jpg)

- Anahtar formu, son satışlar, öne çıkan oyunlar, eklediğin yorumlar ve aranabilir katalog.
- Adını, logonu ve sayfa adresini panelden değiştirirsin. WhatsApp, Discord, e-posta ve web sitesi bağlantıların burada ve giriş kodu sayfasında görünür.
- `/magazan` adresinde, alt alan adında ya da [kendi alan adında](docs/custom-domain.md) açılır.

### Bayi için

![Bayi ayarları: seviye, anahtar kotası ve hesap erişimi](docs/images/dealer.jpg)

Bayiler ana mağazanın oyunlarını kendi adlarıyla satar. Tek kullanımlık davet koduyla başvururlar. Onaydan sonra kendi panelleri, mağaza sayfaları, anahtarları ve müşterileri olur.

- Bayinin hangi hesapları, her birini en çok kaç anahtarda satabileceğini seç.
- Toplam anahtar kotası koy ya da sınırsız bırak.
- Bronz, gümüş ve altın seviyeler: hesaba en düşük seviyeyi ver, bayinin seviyesi değiştikçe erişim kendiliğinden açılıp kapansın.

### Kurulumun sahibi için

- Bütün mağazaları anahtar ve müşteri sayılarıyla gör. Bir mağazanın panelini, sattığı anahtarları bozmadan kapat.
- Mağazanın müşterilerini ara ve onlara hediye anahtar ver.
- Mağazalara, istersen müşterilere de bildirim yayınla.
- Platform ekle. Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox ve PlayStation hazır gelir.
- Sitenin bütün metinlerini panelden değiştir, ziyaretçilerin seçebileceği dilleri belirle, yeni dil ekle. Çeviriyi sayfada yap ya da dil dosyasını indirip geri yükle. Güncellemeler değişikliklerini silmez.
- Kendi adını, logonu ve saat dilimini kullan; hepsi [`.env`](docs/configuration.md) dosyasında.

### API

Siteni ya da Discord botunu bağla: oyunları listele, anahtar üret, anahtara oyun ekle, hesap bilgilerini, e-posta ve 2FA kodlarını al. Limitler ve bekleme süreleri sitedekiyle aynıdır. Mağaza API anahtarını panelde oluşturur ve isterse tek alan adıyla sınırlar.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

Ayrıntılar: [API belgesi](docs/api.tr.md).

### Güvenlik

- Hesap şifreleri, posta şifreleri ve 2FA anahtarları veritabanında şifrelidir. API anahtarlarının yalnızca özeti (hash) saklanır.
- Panelin çalınacak bir şifresi yok: e-postayla altı haneli kod gelir, 3 dakika sonra geçersiz olur.
- Her mağaza yalnızca kendi kayıtlarına ulaşır. Testler her sayfayı ziyaretçi, müşteri, mağaza ve bayi olarak açar.
- Anahtar, giriş ve API denemeleri sınırlıdır.
- Yazı tipleri ve betikler kendi sunucundan gelir; içerik güvenlik politikası (CSP) yabancı betikleri engeller.
- Her değişiklik PHP 8.3 ve 8.4'te, SQLite ve MySQL ile test edilir; sızmış gizli bilgi ve açığı olan paket taranır.

## Desteklenen girişler

| Platform | E-postayla gelen kod | 2FA uygulaması |
|---|---|---|
| Steam | Var; postadaki kullanıcı adından bulunur | Yok; mobil uygulaması farklı türde kod üretir |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Var; postanın gönderildiği adresten bulunur | Var |
| Xbox, PlayStation ve senin eklediklerin | Yok | Var |

![İki girişli oyun: önce Steam, sonra kendi koduyla EA](docs/images/two-logins.jpg)

Her biri oyunun tek girişi de ikinci girişi de olabilir. Birçok hesap aynı posta kutusunu kullanabilir.

Rockstar, EA ve Ubisoft kodu, şifre ya da e-posta değişikliğini onaylamak için de kullanılabilir; ne posta ne de 2FA uygulaması aradaki farkı gösterir. Bu oyunlara anahtar üretirken "Giriş başına en fazla kod" alanını doldur.

## Desteklenen posta kutuları

| Sağlayıcı | Nasıl bağlanır |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | Uygulama şifresi |
| GMX, Zoho, Web.de ve [daha birçoğu](docs/configuration.md#login-code-mailboxes) | Sağlayıcıya göre şifre ya da uygulama şifresi |
| Kendi alan adın | Yaygın sağlayıcıların sunucusu kendiliğinden bulunur, diğerleri [eklenebilir](docs/configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Kurulum sahibinin yaptığı [tek seferlik ayardan](docs/configuration.md#outlook-and-hotmail) sonra Microsoft'un sayfasında giriş |
| Proton | Desteklenmiyor |

Microsoft dışındaki kutularda IMAP açık olmalı.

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

Bayi paneli için `pixel@example.com` adresini kullan. Hediyesi olan bir müşteri hesabı görmek için `demo` kullanıcı adı ve `demo-password` şifresiyle gir.

Demo hesapları uydurma olduğu için e-postayla kod gelmez. Grand Theft Auto V (Steam ve Rockstar) ile EA SPORTS FC 25 (Steam ve EA) oyunlarının 2FA kodları çalışır.

## Kur

Normal sunucu ve Docker adımları [kurulum belgesinde](docs/installation.md) (İngilizce). Docker ile kısaca:

```bash
cp .env.example .env        # APP_URL ve DB_PASSWORD değerlerini yaz
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=sen@example.com
```

SQLite, MySQL ve MariaDB desteklenir. Zamanlanmış görev ya da kuyruk işçisi gerekmez.

| Komut | Ne yapar |
|---|---|
| `php artisan guard:install` | Ayarları sorar, veritabanını hazırlar ve ana mağazayı oluşturur |
| `php artisan guard:login-link <e-posta>` | 10 dakika geçerli, tek kullanımlık panel giriş bağlantısı verir |
| `php artisan guard:reencrypt` | Kayıtlı şifreleri yeni `APP_KEY` ile şifreler. Önce eskisini `APP_PREVIOUS_KEYS` ayarına yaz |

Arayüzün Türkçe açılması için `.env` dosyasında `APP_LOCALE=tr` yap.

## Belgeler

- [Kurulum](docs/installation.md): sunucu, Docker, güncelleme, yedek
- [Yapılandırma](docs/configuration.md): `.env` içindeki bütün ayarlar
- [Mağaza alan adları](docs/custom-domain.md)
- [API](docs/api.tr.md) (Türkçe)
- [Katkı](CONTRIBUTING.md) ve [güvenlik bildirimi](SECURITY.md)

Laravel 12, Tailwind CSS ve Alpine.js ile yazıldı. On dil hazır gelir, panelden yenisi eklenir; bir dili projeye eklemek için [Texts and languages](CONTRIBUTING.md#texts-and-languages) bölümüne bak.

Hata mı buldun, fikrin mi var? [Issue aç](https://github.com/Latth/latth-guard/issues).

## Kullanmadan önce

LatthGuard'ın Valve, Rockstar Games ya da başka bir şirketle bağlantısı yoktur. Steam ve Steam Guard, Valve Corporation'ın ticari markalarıdır.

Birçok platform, hesap paylaşmayı ya da satmayı sözleşmesinde kısıtlar. Kullanımının bu sözleşmelere ve yasalara uygunluğu senin sorumluluğundadır.

## Lisans

[MIT](LICENSE)
