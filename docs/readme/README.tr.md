<div align="center">

<img src="../../public/favicon.svg" width="80" alt="">

# LatthGuard

**Oyun hesabı erişimi sat, giriş kodlarını elle göndermekle uğraşma.**

Müşterin anahtarını girer, hesabını görür ve giriş kodunu sana sormadan, günün her saati alır.<br>Steam, Rockstar, EA, Ubisoft ve Epic Games ile çalışır. Ücretsiz ve açık kaynaklıdır, kendi sunucunda durur.

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT lisansı](https://img.shields.io/badge/license-MIT-ffc845)](../../LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](../../README.md) · **Türkçe** · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [العربية](README.ar.md) · [简体中文](README.zh.md)

[Nasıl çalışır?](#nasıl-çalışır) · [Özellikler](#özellikler) · [Dene](#bilgisayarında-dene) · [Kur](#kur) · [Belgeler](#belgeler)

![Ana sayfa: müşteri anahtarını giriyor](../images/home.jpg)

</div>

## Nasıl çalışır?

1. **Hesabı eklersin:** oyun, kullanıcı adı, şifre ve giriş kodunun geldiği posta kutusu ya da 2FA anahtarı.
2. **Bir anahtar üretip** müşterine gönderirsin.
3. **Müşterin anahtarı girer,** oyuna giriş yapar ve oyun kod isteyince bir düğmeye basar.

Bir Steam hesabında akış şöyledir:

```mermaid
sequenceDiagram
    actor C as Müşteri
    participant L as LatthGuard
    participant M as Posta kutusu
    C->>L: Anahtarı girer
    L-->>C: Kullanıcı adı ve şifre
    C->>L: Giriş kodunu ister
    L->>M: En yeni Steam Guard postasını arar
    M-->>L: Kodun olduğu posta
    L-->>C: Yalnızca kod
```

Müşteri posta kutusunu da 2FA anahtarını da görmez. Steam ve Epic Games'in şifre sıfırlama gibi hesabı ele geçirmeye yarayan postaları atlanır. Rockstar, EA ve Ubisoft kodun ne için olduğunu postada yazmaz; bu oyunlarda [kod sayısını sınırla](#hangi-girişler-çalışır).

## Kimler kullanır?

| Rol | Neler yapabilir? |
|---|---|
| **Müşteri** | Anahtarla oyunu açar, giriş kodunu alır, hediyesini alır, sorun bildirir |
| **Mağaza** | Hesap ekler, anahtar üretir, satışları ve raporları izler, kendi sayfası olur |
| **Bayi** | Senin oyunlarını, koyduğun sınırlar içinde kendi adıyla satar |
| **Site sahibi** | Bütün siteyi yönetir: mağazalar, bayiler, bildirimler, platformlar ve diller |

## Özellikler

### Müşterilerin için

| Hesap sayfası | Oyunlar ve hediyeler |
|---|---|
| ![Kapak, mağazanın notu, kullanıcı adı ve şifreyle hesap sayfası](../images/account.jpg) | ![Müşterinin oyunları ve alınmayı bekleyen hediye](../images/rewards.jpg) |

- **Üyelik gerekmez.** Kullanıcı adını, şifreyi, bitiş tarihini ve notunu görmek için anahtar yeter.
- **Gece gündüz kod.** Steam, Rockstar, EA, Ubisoft ve Epic Games kodları hesabın posta kutusundan gelir. 2FA kodları anında hesaplanır.
- **İki girişli oyunlar.** Steam'deki GTA V ayrıca Rockstar, FC 25 ise EA hesabı ister. Sayfa ikisini numaralı adımlar olarak gösterir; her adımın kendi kod düğmesi vardır.
- **Tek anahtarda birden çok oyun.** Oyunları sen seçersin ya da müşteri katalogdan seçer.
- **Hediyeler.** "5 al 1 hediye" kampanyasında müşteri kaç oyun kaldığını görür ve hediyesini kendisi alır.
- **Sorun bildirme.** Müşteri listeden sorunu seçer ve anlatır. Rapor, anahtar ve oyun bilgisiyle sana ulaşır.
- **Bütün anahtarlar tek yerde.** İsteyen müşteri kullanıcı adı ve şifreyle hesap açar. E-posta istenmez.

### Mağazan için

| Panel | Anahtar üretme |
|---|---|
| ![Satış rakamlarıyla mağaza paneli](../images/panel.jpg) | ![Anahtar üretme formu](../images/keys.jpg) |

- **Hesaplar:** Oyunu Steam'de ara, adı ve kapağı kendiliğinden dolsun. Posta kutusunu bir kez kaydet, birçok hesapta kullan.
- **Anahtarlar:** Tek seferde 1.000 anahtara kadar üret. Oyun sayısını, süreyi, iki kod arasındaki beklemeyi ve giriş başına en fazla kod sayısını sen belirlersin.
- **Satışlar:** Çok satanları, son hareketleri ve açık raporları tek sayfada gör.
- **Kendi sayfan:** Adın, logon ve iletişim bağlantıların `/your-store` gibi bir adreste, alt alan adında ya da [kendi alan adında](../custom-domain.md).
- **Dört tema:** Sade, Sahne, Arena ve Vitrin, müşterinin gördüğü bütün sayfaların görünümünü değiştirir. Panelden birini seç, vurgu rengini belirle; istersen mağazalar kendi temasını seçsin.

![Anahtar formu, son satışlar ve oyunlarla mağaza sayfası](../images/store.jpg)

<details>
<summary><b>Mağazanın bütün özellikleri</b></summary>

**Hesaplar**

- Steam kapağı yerine kendi resmini ya da kısa bir video kullanabilirsin.
- İkinci hesap isteyen oyuna ikinci girişi ekle. Steam'den seçilen oyunda doğru platform önerilir.
- Her girişin kodu e-postayla, Google Authenticator gibi bir 2FA uygulamasından ya da ikisinden birden gelebilir; kod hiç olmayabilir de. 2FA anahtarı QR kodunun resminden okunabilir.
- Oyun herkese açık olabilir ya da yalnızca kendi anahtarıyla açılır. Müşteriye not bırakabilirsin.
- Bütün hesapları JSON olarak indirebilirsin. Dosyada şifreler açık yazar, güvenli bir yerde sakla.

**Anahtarlar**

- Anahtarların başına kendi ön ekini koy ve hepsini TXT olarak indir.
- Bir anahtar 1-10 oyun taşıyabilir. Süresi, müşteri anahtarı ilk kullandığında başlar.
- Anahtara ya da oyuna göre ara; etkin, kullanılmamış, süresi dolmuş ve kapalı olanları süz.
- Oyunu değiştir, yeni oyun ekle, anahtarı kapat ya da beklemeyi ve kod sayısını sıfırla. İlk ve son kullanımı, son IP adresini de görürsün.

**Müşteriler ve satış**

- Her raporun bir durumu vardır: yeni, işlemde ya da çözüldü.
- Beş hazır kampanyadan birini aç ya da kendi duyurunu yaz.
- Sayfanda son satışlar, öne çıkan oyunlar, eklediğin yorumlar ve aranabilir katalog görünür.

</details>

### Bayilerin için

Bayiler tek kullanımlık davet koduyla başvurur. Onayladığında kendi panelleri, sayfaları, anahtarları ve müşterileri olur. Şunlara sen karar verirsin:

- hangi hesapları satabilecekleri ve her biri için kaç anahtar üretebilecekleri
- toplamda kaç anahtar üretebilecekleri
- seviyeleri: bronz, gümüş ya da altın. Bir hesabı belli bir seviye ve üstüne ayırabilirsin.

![Bayi ayarları: seviye, anahtar kotası ve hesap erişimi](../images/dealer.jpg)

### Site sahibi için

- **Mağazalar:** Her mağazayı anahtarları ve müşterileriyle gör. Bir mağazanın panelini kapatabilirsin; sattığı anahtarlar çalışmaya devam eder.
- **Müşteriler:** Bir mağazanın müşterilerini ara ve onlara hediye anahtar ver.
- **Bildirimler:** Bütün mağazalara, istersen müşterilere de yaz.
- **Platformlar:** Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox ve PlayStation hazır gelir. Başkalarını ekleyebilirsin.
- **Görünüm:** Kendi adını, logonu ve saat dilimini [`.env`](../configuration.md) dosyasında ayarla.

### On dilde

| Aynı sayfa üç dilde | Metinleri panelde düzenleme |
|---|---|
| ![Üç telefonda Almanca, Arapça ve Çince ana sayfa](../images/languages.jpg) | ![İspanyolca metinlerin düzenlendiği panel sayfası](../images/texts.jpg) |

Türkçe, İngilizce, Almanca, Fransızca, İspanyolca, Portekizce, İtalyanca, Rusça, Arapça ve Çince hazır gelir. Arapça sayfalar sağdan sola akar. Panelde şunları yapabilirsin:

- sitenin bütün metinlerini değiştirmek
- ziyaretçilerin seçebileceği dilleri ve yeni ziyaretçinin göreceği dili belirlemek
- yeni dil eklemek; çeviriyi sayfada ya da bir dosyada yapmak

Güncellemeler değişikliklerini silmez.

## Bilgisayarında dene

PHP 8.3 ya da üstü, Composer ve Node.js 22 ya da üstü gerekir. Veritabanı sunucusu gerekmez.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` birkaç soru sorar. E-postanı yaz, kalanlarda önerilen yanıtları kabul et. Sonra etrafa bak:

| Görmek istediğin | Ne yapmalısın? |
|---|---|
| Müşteri sayfası | http://localhost:8000 adresini aç ve `NOVA-DEMO` anahtarını gir |
| Mağaza paneli | `php artisan guard:login-link nova@example.com` komutunu çalıştır ve bağlantıyı aç |
| Bayi paneli | Aynı komutu `pixel@example.com` ile çalıştır |
| Site sahibinin sayfaları | Aynı komutu kurulumda yazdığın e-postayla çalıştır |
| Hediyesi olan bir müşteri | Müşteri sayfasında `demo` adı ve `demo-password` şifresiyle giriş yap |

Demo hesapları uydurma olduğu için e-postayla kod gelmez. Grand Theft Auto V ile EA SPORTS FC 25 oyunlarının 2FA kodları çalışır.

## Kur

LatthGuard, PHP olan normal bir sunucuda ya da Docker ile çalışır. [Kurulum belgesi](../installation.md) ikisini de adım adım anlatır. Docker ile kısaca:

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

`.env` dosyasında `APP_URL` ayarına insanların açacağı adresi, `DB_PASSWORD` ayarına yeni bir şifre yaz. Sonra:

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

Son komut, panelini açan bir bağlantı verir. SQLite, MySQL ve MariaDB desteklenir. Zamanlanmış görev ya da kuyruk işçisi gerekmez.

Yeni ziyaretçilerin siteyi Türkçe görmesi için `.env` dosyasında `APP_LOCALE=tr` yap ya da dili panelden varsayılan seç.

| Komut | Ne yapar? |
|---|---|
| `php artisan guard:install` | Ayarları sorar, veritabanını hazırlar ve ana mağazayı oluşturur |
| `php artisan guard:login-link <email>` | Panele giriş bağlantısı verir. Bağlantı bir kez, 10 dakika içinde çalışır |
| `php artisan guard:reencrypt` | Kayıtlı şifreleri yeni `APP_KEY` ile şifreler. Önce eskisini `APP_PREVIOUS_KEYS` ayarına yaz |

## Hangi girişler çalışır?

Bir oyunun tek girişi de olabilir, önce Steam sonra EA gibi iki girişi de. Birçok hesap aynı posta kutusunu kullanabilir.

| Platform | E-postayla gelen kod | 2FA uygulaması |
|---|---|---|
| Steam | Var, postadaki kullanıcı adından bulunur | Yok, Steam uygulaması farklı türde kod üretir |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Var, postanın gönderildiği adresten bulunur | Var |
| Xbox, PlayStation ve senin eklediklerin | Yok | Var |

![İki girişli oyun: önce Steam, sonra kendi koduyla EA](../images/two-logins.jpg)

**Bilmende fayda var:** Rockstar, EA ve Ubisoft kodu, yeni şifreyi ya da e-posta adresini onaylamak için de kullanılabilir; ne posta ne de 2FA uygulaması aradaki farkı gösterir. Bu oyunlara anahtar üretirken "Giriş başına en fazla kod" alanını doldur.

## Hangi posta kutuları çalışır?

| Sağlayıcı | Nasıl bağlanır? |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | Uygulama şifresiyle |
| GMX, Zoho, Web.de ve [daha birçoğu](../configuration.md#login-code-mailboxes) | Sağlayıcıya göre kendi şifresiyle ya da uygulama şifresiyle |
| Kendi alan adın | Yaygın sağlayıcıların posta sunucusu kendiliğinden bulunur. [Başkalarını ekleyebilirsin](../configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Microsoft'un sayfasında giriş yaparsın. Bunu site sahibi [bir kez ayarlar](../configuration.md#outlook-and-hotmail) |
| Proton | Desteklenmiyor |

Microsoft dışındaki kutularda IMAP açık olmalı.

## API

Siteni ya da Discord botunu bağla: oyunları listele, anahtar üret, anahtara oyun ekle, hesap bilgilerini ve giriş kodlarını al. Limitler ve beklemeler sitedekiyle aynıdır. API anahtarını panelde oluşturur, istersen tek alan adıyla sınırlarsın.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

Bütün istekler [API belgesinde](../api.tr.md).

## Güvenlik

- **Şifreli:** Hesap şifreleri, posta şifreleri ve 2FA anahtarları veritabanında şifreli durur. API anahtarlarının yalnızca özeti (hash) saklanır.
- **Panel şifresi yok:** E-postayla altı haneli kod gelir ve 3 dakika sonra geçersiz olur.
- **Mağazalar ayrı:** Her mağaza yalnızca kendi kayıtlarına ulaşır. Testler her sayfayı ziyaretçi, müşteri, mağaza ve bayi olarak açar.
- **Denemeler sınırlı:** Anahtar, giriş ve API sonsuza kadar denenemez. Başka sitelerin betikleri engellenir.
- **Test edilir:** Her değişiklik PHP 8.3 ve 8.4'te, SQLite ve MySQL ile çalıştırılır; sızmış gizli bilgi ve açığı olan paket taranır.

## Belgeler

| Sayfa | İçinde ne var? |
|---|---|
| [Kurulum](../installation.md) | Sunucu, Docker, güncelleme ve yedek |
| [Yapılandırma](../configuration.md) | `.env` içindeki bütün ayarlar |
| [Mağaza alan adları](../custom-domain.md) | Alt alan adları ve mağazanın kendi alan adı |
| [API](../api.tr.md) | İstekler ve yanıtlar |
| [Katkı](../../CONTRIBUTING.md) | Geliştirme, testler ve [dil ekleme](../../CONTRIBUTING.md#texts-and-languages) |
| [Güvenlik](../../SECURITY.md) | Güvenlik açığı nasıl bildirilir? |

API belgesi Türkçe, diğer sayfalar İngilizcedir.

LatthGuard; Laravel 12, Tailwind CSS ve Alpine.js ile yazıldı.

Hata mı buldun, fikrin mi var? [Issue aç](https://github.com/Latth/latth-guard/issues).

## Geliştirme ekibi

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="../images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>Baş Geliştirici</b>
<br>
Mimari, ana ürün ve yeni özellikler
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="../images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>Güvenlik ve Bakım Sorumlusu</b>
<br>
Güvenlik açıklarının giderilmesi, güncellemeler ve düzenli bakım
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## Kullanmadan önce

LatthGuard'ın Valve, Rockstar Games ya da başka bir şirketle bağlantısı yoktur. Steam ve Steam Guard, Valve Corporation'ın ticari markalarıdır.

Birçok platform, hesap paylaşmayı ya da satmayı sözleşmesinde kısıtlar. Kullanımının bu sözleşmelere ve yasalara uygunluğu senin sorumluluğundadır.

## Lisans

[MIT](../../LICENSE)
