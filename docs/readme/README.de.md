<div align="center">

<img src="../../public/favicon.svg" width="80" alt="">

# LatthGuard

**Verkaufe Zugang zu Spielkonten, ohne Anmeldecodes von Hand zu verschicken.**

Dein Kunde gibt einen Schlüssel ein, sieht das Konto und holt sich den Anmeldecode zu jeder Uhrzeit, ohne dich zu fragen.<br>LatthGuard funktioniert mit Steam, Rockstar, EA, Ubisoft und Epic Games, ist kostenlos und quelloffen und läuft auf deinem eigenen Server.

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT-Lizenz](https://img.shields.io/badge/license-MIT-ffc845)](../../LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](../../README.md) · [Türkçe](README.tr.md) · **Deutsch** · [Français](README.fr.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [العربية](README.ar.md) · [简体中文](README.zh.md)

[So funktioniert es](#so-funktioniert-es) · [Funktionen](#funktionen) · [Ausprobieren](#auf-deinem-computer-ausprobieren) · [Installieren](#installieren) · [Dokumentation](#dokumentation)

![Startseite: Der Kunde gibt einen Schlüssel ein](../images/home.jpg)

</div>

## So funktioniert es

1. **Du fügst ein Konto hinzu:** das Spiel, Benutzername und Passwort sowie das Postfach oder den 2FA-Schlüssel, aus dem der Anmeldecode kommt.
2. **Du erstellst einen Schlüssel** und schickst ihn deinem Kunden.
3. **Dein Kunde gibt den Schlüssel ein,** meldet sich im Spiel an und drückt einen Knopf, sobald das Spiel nach einem Code fragt.

Bei einem Steam-Konto läuft das so ab:

```mermaid
sequenceDiagram
    actor C as Kunde
    participant L as LatthGuard
    participant M as Postfach
    C->>L: Gibt den Schlüssel ein
    L-->>C: Benutzername und Passwort
    C->>L: Fragt nach dem Anmeldecode
    L->>M: Sucht die neueste Steam-Guard-Mail
    M-->>L: Mail mit dem Code
    L-->>C: Nur der Code
```

Der Kunde sieht weder das Postfach noch den 2FA-Schlüssel. Mails von Steam und Epic Games, mit denen man das Konto übernehmen könnte, etwa zum Zurücksetzen des Passworts, werden übersprungen. Rockstar, EA und Ubisoft schreiben nicht in die Mail, wofür ein Code ist. [Begrenze bei diesen Spielen die Zahl der Codes](#welche-anmeldungen-funktionieren).

## Für wen ist es?

| Rolle | Was sie tun kann |
|---|---|
| **Kunde** | Ein Spiel mit einem Schlüssel öffnen, Anmeldecodes holen, Geschenke abholen und Probleme melden |
| **Shop** | Konten hinzufügen, Schlüssel erstellen, Verkäufe und Meldungen verfolgen und eine eigene Seite haben |
| **Händler** | Die Spiele deines Shops unter eigenem Namen verkaufen, innerhalb deiner Grenzen |
| **Betreiber** | Die ganze Website verwalten: Shops, Händler, Mitteilungen, Plattformen und Sprachen |

## Funktionen

### Für deine Kunden

| Kontoseite | Spiele und Geschenke |
|---|---|
| ![Kontoseite mit Cover, Hinweis des Shops, Benutzername und Passwort](../images/account.jpg) | ![Die Spiele eines Kunden und ein Gratisspiel zum Abholen](../images/rewards.jpg) |

- **Keine Registrierung.** Ein Schlüssel genügt, um Benutzername, Passwort, Ablaufdatum und deinen Hinweis zu sehen.
- **Codes rund um die Uhr.** Codes von Steam, Rockstar, EA, Ubisoft und Epic Games kommen aus dem Postfach des Kontos. 2FA-Codes werden sofort berechnet.
- **Spiele mit zwei Anmeldungen.** GTA V auf Steam verlangt zusätzlich ein Rockstar-Konto, FC 25 ein EA-Konto. Die Seite zeigt beide als nummerierte Schritte, jeden mit eigenem Code-Knopf.
- **Mehrere Spiele auf einem Schlüssel.** Du wählst die Spiele aus, oder der Kunde sucht sie sich in deinem Katalog aus.
- **Geschenke.** Bei „5 kaufen, 1 gratis“ sehen Kunden, wie viele Spiele noch fehlen, und holen sich das Gratisspiel selbst.
- **Hilfe bei Problemen.** Der Kunde wählt ein Problem aus einer Liste und beschreibt es. Die Meldung kommt mit Schlüssel und Spiel bei dir an.
- **Alle Schlüssel an einem Ort.** Wer möchte, legt ein Konto mit Benutzername und Passwort an. Eine E-Mail-Adresse wird nicht verlangt.

### Für deinen Shop

| Übersicht | Schlüssel erstellen |
|---|---|
| ![Übersicht des Shops mit Verkaufszahlen](../images/panel.jpg) | ![Formular zum Erstellen von Schlüsseln](../images/keys.jpg) |

- **Konten:** Suche ein Spiel auf Steam, und Name und Cover werden ausgefüllt. Speichere ein Postfach einmal und nutze es für viele Konten.
- **Schlüssel:** Erstelle bis zu 1.000 Schlüssel auf einmal. Du bestimmst die Zahl der Spiele, die Laufzeit, die Wartezeit zwischen zwei Codes und die Höchstzahl der Codes pro Anmeldung.
- **Verkäufe:** Bestseller, letzte Aktivitäten und offene Meldungen siehst du auf einer Seite.
- **Deine eigene Seite:** Dein Name, dein Logo und deine Kontaktlinks unter `/your-store`, auf einer Subdomain oder auf [deiner eigenen Domain](../custom-domain.md).
- **Vier Designs:** Schlicht, Bühne, Arena und Schaufenster ändern das Aussehen aller Seiten, die deine Kunden sehen. Wähle eines im Panel, bestimme die Akzentfarbe und lass Shops auf Wunsch ihr eigenes wählen.

![Seite eines Shops mit Schlüsselformular, letzten Verkäufen und Spielen](../images/store.jpg)

<details>
<summary><b>Alle Funktionen für Shops</b></summary>

**Konten**

- Statt des Steam-Covers kannst du ein eigenes Bild oder ein kurzes Video verwenden.
- Füge einem Spiel, das danach fragt, eine zweite Anmeldung hinzu. Bei einem Spiel aus der Steam-Suche wird die passende Plattform vorgeschlagen.
- Der Code jeder Anmeldung kann per E-Mail kommen, aus einer 2FA-App wie Google Authenticator, auf beiden Wegen oder gar nicht. Der 2FA-Schlüssel lässt sich aus einem Bild des QR-Codes lesen.
- Ein Spiel kann für alle offen sein oder nur mit einem eigenen Schlüssel. Du kannst dem Kunden einen Hinweis hinterlassen.
- Du kannst alle Konten als JSON herunterladen. Die Datei enthält die Passwörter im Klartext, bewahre sie also sicher auf.

**Schlüssel**

- Stelle den Schlüsseln dein eigenes Präfix voran und lade sie als TXT-Datei herunter.
- Ein Schlüssel kann 1 bis 10 Spiele enthalten. Seine Laufzeit beginnt, wenn der Kunde ihn zum ersten Mal benutzt.
- Suche nach Schlüssel oder Spiel und filtere nach aktiv, unbenutzt, abgelaufen und deaktiviert.
- Tausche ein Spiel aus, füge ein weiteres hinzu, schalte einen Schlüssel ab oder setze Wartezeit und Codezähler zurück. Du siehst auch die erste und letzte Nutzung und die letzte IP-Adresse.

**Kunden und Verkäufe**

- Jede Meldung hat einen Status: neu, in Arbeit oder gelöst.
- Schalte eine von fünf fertigen Kampagnen ein oder schreibe deine eigene Ankündigung.
- Deine Seite zeigt letzte Verkäufe, empfohlene Spiele, die Bewertungen, die du hinzufügst, und einen Katalog mit Suche.

</details>

### Für deine Händler

Händler bewerben sich mit einem Einladungscode, der einmal gilt. Nach deiner Zustimmung haben sie ein eigenes Panel, eine eigene Seite, eigene Schlüssel und eigene Kunden. Du entscheidest:

- welche Konten sie verkaufen dürfen und wie viele Schlüssel sie für jedes erstellen können
- wie viele Schlüssel sie insgesamt erstellen können
- ihre Stufe: Bronze, Silber oder Gold. Ein Konto kann ab einer bestimmten Stufe reserviert sein.

![Einstellungen eines Händlers: Stufe, Schlüsselkontingent und Kontozugriff](../images/dealer.jpg)

### Für den Betreiber der Website

- **Shops:** Sieh jeden Shop mit seinen Schlüsseln und Kunden. Du kannst das Panel eines Shops abschalten; die verkauften Schlüssel funktionieren weiter.
- **Kunden:** Suche die Kunden eines Shops und schenke ihnen Schlüssel.
- **Mitteilungen:** Schreibe an alle Shops oder auch an die Kunden.
- **Plattformen:** Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox und PlayStation sind schon da. Weitere kannst du hinzufügen.
- **Aussehen:** Lege deinen Namen, dein Logo und deine Zeitzone in der [`.env`](../configuration.md) fest.

### In zehn Sprachen

| Dieselbe Seite in drei Sprachen | Texte im Panel bearbeiten |
|---|---|
| ![Startseite auf drei Handys, auf Deutsch, Arabisch und Chinesisch](../images/languages.jpg) | ![Seite im Panel, auf der die spanischen Texte bearbeitet werden](../images/texts.jpg) |

Deutsch, Englisch, Türkisch, Französisch, Spanisch, Portugiesisch, Italienisch, Russisch, Arabisch und Chinesisch sind dabei. Arabische Seiten laufen von rechts nach links. Im Panel kannst du:

- jeden Text der Website ändern
- festlegen, welche Sprachen Besucher wählen können und welche neue Besucher sehen
- eine Sprache hinzufügen und sie auf der Seite oder in einer Datei übersetzen

Updates löschen deine Änderungen nicht.

## Auf deinem Computer ausprobieren

Du brauchst PHP 8.3 oder neuer, Composer und Node.js 22 oder neuer. Einen Datenbankserver brauchst du nicht.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` stellt ein paar Fragen. Gib deine E-Mail-Adresse ein und übernimm sonst die vorgeschlagenen Antworten. Dann sieh dich um:

| Das willst du sehen | Das machst du |
|---|---|
| Die Kundenseite | Öffne http://localhost:8000 und gib den Schlüssel `NOVA-DEMO` ein |
| Das Panel eines Shops | Führe `php artisan guard:login-link nova@example.com` aus und öffne den Link |
| Das Panel eines Händlers | Derselbe Befehl mit `pixel@example.com` |
| Die Seiten des Betreibers | Derselbe Befehl mit der E-Mail-Adresse, die du bei der Einrichtung angegeben hast |
| Einen Kunden mit Geschenk | Melde dich auf der Kundenseite als `demo` mit dem Passwort `demo-password` an |

Die Demo-Konten sind erfunden, deshalb kommt kein Code per E-Mail an. Die 2FA-Codes von Grand Theft Auto V und EA SPORTS FC 25 funktionieren.

## Installieren

LatthGuard läuft auf einem normalen Server mit PHP oder mit Docker. Die [Installationsanleitung](../installation.md) erklärt beides Schritt für Schritt. Kurz gesagt, mit Docker:

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

Trage in der `.env` bei `APP_URL` die Adresse ein, die die Leute öffnen, und bei `DB_PASSWORD` ein neues Passwort. Dann:

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

Der letzte Befehl gibt einen Link aus, der dein Panel öffnet. SQLite, MySQL und MariaDB werden unterstützt. Du brauchst weder Cronjob noch Queue-Worker.

Damit neue Besucher die Website auf Deutsch sehen, setze `APP_LOCALE=de` in der `.env` oder mache Deutsch im Panel zur Standardsprache.

| Befehl | Was er macht |
|---|---|
| `php artisan guard:install` | Fragt die Einstellungen ab, richtet die Datenbank ein und legt den Hauptshop an |
| `php artisan guard:login-link <email>` | Gibt einen Link zur Anmeldung im Panel aus. Er gilt einmal und 10 Minuten lang |
| `php artisan guard:reencrypt` | Verschlüsselt die gespeicherten Passwörter mit einem neuen `APP_KEY`. Trage den alten vorher in `APP_PREVIOUS_KEYS` ein |

## Welche Anmeldungen funktionieren?

Ein Spiel kann eine oder zwei Anmeldungen haben, zum Beispiel erst Steam und dann EA. Viele Konten können sich ein Postfach teilen.

| Plattform | Code per E-Mail | 2FA-App |
|---|---|---|
| Steam | Ja, erkannt am Benutzernamen in der Mail | Nein, die Steam-App verwendet eine andere Art von Code |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Ja, erkannt an der Adresse, an die die Mail geht | Ja |
| Xbox, PlayStation und selbst hinzugefügte Plattformen | Nein | Ja |

![Ein Spiel mit zwei Anmeldungen: erst Steam, dann EA mit eigenem Code](../images/two-logins.jpg)

**Gut zu wissen:** Ein Code von Rockstar, EA oder Ubisoft kann auch ein neues Passwort oder eine neue E-Mail-Adresse bestätigen, und weder die Mail noch die 2FA-App zeigen den Unterschied. Fülle „Höchstzahl der Codes pro Anmeldung“ aus, wenn du Schlüssel für diese Spiele erstellst.

## Welche Postfächer funktionieren?

| Anbieter | So wird es verbunden |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | Mit einem App-Passwort |
| GMX, Zoho, Web.de und [viele weitere](../configuration.md#login-code-mailboxes) | Je nach Anbieter mit dem Passwort oder einem App-Passwort |
| Deine eigene Domain | Der Mailserver gängiger Hoster wird automatisch gefunden. Du kannst [weitere hinzufügen](../configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Du meldest dich auf der Seite von Microsoft an. Der Betreiber [richtet das einmal ein](../configuration.md#outlook-and-hotmail) |
| Proton | Wird nicht unterstützt |

IMAP muss im Postfach eingeschaltet sein, außer bei Microsoft.

## API

Verbinde deinen Shop oder deinen Discord-Bot: Spiele auflisten, einen Schlüssel erstellen, einem Schlüssel ein Spiel hinzufügen sowie Kontodaten und Anmeldecodes abrufen. Grenzen und Wartezeiten sind dieselben wie auf der Website. Den API-Schlüssel erstellst du im Panel und kannst ihn auf eine Domain beschränken.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

Alle Anfragen stehen in der [API-Dokumentation](../api.md).

## Sicherheit

- **Verschlüsselt:** Kontopasswörter, Postfachpasswörter und 2FA-Schlüssel liegen verschlüsselt in der Datenbank. Von API-Schlüsseln wird nur ein Hash gespeichert.
- **Kein Panel-Passwort:** Ein sechsstelliger Code kommt per E-Mail und läuft nach 3 Minuten ab.
- **Getrennte Shops:** Jeder Shop erreicht nur seine eigenen Daten. Tests öffnen jede Seite als Besucher, Kunde, Shop und Händler.
- **Begrenzte Versuche:** Schlüssel, Anmeldungen und die API lassen sich nicht endlos durchprobieren. Skripte von fremden Websites werden blockiert.
- **Getestet:** Jede Änderung läuft auf PHP 8.3 und 8.4 mit SQLite und MySQL und wird auf durchgesickerte Geheimnisse und unsichere Pakete geprüft.

## Dokumentation

| Seite | Was drinsteht |
|---|---|
| [Installation](../installation.md) | Server, Docker, Updates und Backups |
| [Konfiguration](../configuration.md) | Jede Einstellung in der `.env` |
| [Shop-Domains](../custom-domain.md) | Subdomains und die eigene Domain eines Shops |
| [API](../api.md) | Anfragen und Antworten |
| [Mitmachen](../../CONTRIBUTING.md) | Entwicklung, Tests und [eine Sprache hinzufügen](../../CONTRIBUTING.md#texts-and-languages) |
| [Sicherheit](../../SECURITY.md) | So meldest du eine Sicherheitslücke |

Diese Seiten sind auf Englisch.

LatthGuard ist mit Laravel 12, Tailwind CSS und Alpine.js gebaut.

Einen Fehler gefunden oder eine Idee? [Eröffne ein Issue](https://github.com/Latth/latth-guard/issues).

## Entwicklungsteam

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="../images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>Leitung Entwicklung</b>
<br>
Architektur, Kernprodukt und neue Funktionen
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="../images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>Leitung Sicherheit und Wartung</b>
<br>
Sicherheitskorrekturen, Updates und laufende Wartung
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## Bevor du es benutzt

LatthGuard steht in keiner Verbindung zu Valve, Rockstar Games oder einem anderen Unternehmen und wird von keinem unterstützt. Steam und Steam Guard sind Marken der Valve Corporation.

Viele Plattformen schränken das Teilen oder Verkaufen von Konten in ihren Bedingungen ein. Ob deine Nutzung diesen Bedingungen und dem Gesetz entspricht, liegt in deiner Verantwortung.

## Lizenz

[MIT](../../LICENSE)
