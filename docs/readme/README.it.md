<div align="center">

<img src="../../public/favicon.svg" width="80" alt="">

# LatthGuard

**Vendi l'accesso ad account di gioco senza inviare a mano i codici di accesso.**

Il tuo cliente inserisce una chiave, vede l'account e ottiene il codice di accesso a qualsiasi ora, senza chiederti nulla.<br>LatthGuard funziona con Steam, Rockstar, EA, Ubisoft ed Epic Games. È gratuito, open source e gira sul tuo server.

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![Licenza MIT](https://img.shields.io/badge/license-MIT-ffc845)](../../LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](../../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · [Português](README.pt.md) · **Italiano** · [Русский](README.ru.md) · [العربية](README.ar.md) · [简体中文](README.zh.md)

[Come funziona](#come-funziona) · [Funzioni](#funzioni) · [Provalo](#provalo-sul-tuo-computer) · [Installa](#installa) · [Documentazione](#documentazione)

![Pagina iniziale: il cliente inserisce una chiave](../images/home.jpg)

</div>

## Come funziona

1. **Aggiungi un account:** il gioco, il nome utente, la password e la casella o la chiave segreta 2FA da cui arriva il codice di accesso.
2. **Generi una chiave** e la invii al tuo cliente.
3. **Il cliente inserisce la chiave,** accede al gioco e preme un pulsante quando il gioco chiede un codice.

Con un account Steam funziona così:

```mermaid
sequenceDiagram
    actor C as Cliente
    participant L as LatthGuard
    participant M as Casella
    C->>L: Inserisce la chiave
    L-->>C: Nome utente e password
    C->>L: Chiede il codice di accesso
    L->>M: Cerca l'ultima mail di Steam Guard
    M-->>L: Mail con il codice
    L-->>C: Solo il codice
```

Il cliente non vede mai la casella né la chiave segreta 2FA. Le mail di Steam ed Epic Games che permetterebbero di prendersi l'account, come quella per reimpostare la password, vengono saltate. Rockstar, EA e Ubisoft non scrivono nella mail a cosa serve un codice, quindi per questi giochi [limita il numero di codici](#quali-accessi-funzionano).

## Per chi è?

| Ruolo | Cosa può fare |
|---|---|
| **Cliente** | Aprire un gioco con una chiave, ottenere i codici di accesso, ritirare i regali e segnalare un problema |
| **Negozio** | Aggiungere account, generare chiavi, seguire vendite e segnalazioni e avere una propria pagina |
| **Rivenditore** | Vendere i giochi del tuo negozio con il proprio nome, entro i limiti che stabilisci |
| **Proprietario** | Gestire tutto il sito: negozi, rivenditori, avvisi, piattaforme e lingue |

## Funzioni

### Per i tuoi clienti

| Pagina dell'account | Giochi e regali |
|---|---|
| ![Pagina dell'account con la copertina, la nota del negozio, il nome utente e la password](../images/account.jpg) | ![I giochi di un cliente e un gioco gratis da ritirare](../images/rewards.jpg) |

- **Nessuna registrazione.** Basta una chiave per vedere nome utente, password, data di scadenza e la tua nota.
- **Codici giorno e notte.** I codici di Steam, Rockstar, EA, Ubisoft ed Epic Games arrivano dalla casella dell'account. I codici 2FA vengono calcolati sul momento.
- **Giochi con due accessi.** GTA V su Steam chiede anche un account Rockstar, e FC 25 un account EA. La pagina li mostra come passaggi numerati, ognuno con il proprio pulsante per il codice.
- **Più giochi su una chiave.** Scegli tu i giochi, oppure li sceglie il cliente dal tuo catalogo.
- **Regali.** Con "compra 5, 1 è gratis" i clienti vedono quanti giochi mancano e ritirano da soli quello gratis.
- **Aiuto con i problemi.** Il cliente sceglie un problema da un elenco e lo descrive. La segnalazione ti arriva con la chiave e il gioco.
- **Tutte le chiavi in un unico posto.** Chi vuole può creare un account con nome utente e password. Non viene chiesta nessuna email.

### Per il tuo negozio

| Pannello | Generare chiavi |
|---|---|
| ![Pannello del negozio con i dati di vendita](../images/panel.jpg) | ![Modulo per generare chiavi](../images/keys.jpg) |

- **Account:** Cerca un gioco su Steam e nome e copertina si compilano da soli. Salva una casella una volta e usala per molti account.
- **Chiavi:** Genera fino a 1.000 chiavi alla volta. Decidi tu il numero di giochi, la durata, l'attesa tra due codici e il massimo di codici per accesso.
- **Vendite:** Vedi i più venduti, l'attività recente e le segnalazioni aperte in una sola pagina.
- **La tua pagina:** Il tuo nome, il tuo logo e i tuoi contatti su `/your-store`, su un sottodominio o sul [tuo dominio](../custom-domain.md).
- **Quattro temi:** Semplice, Palcoscenico, Arena e Vetrina cambiano l'aspetto di tutte le pagine che vedono i tuoi clienti. Scegline uno nel pannello, imposta il colore d'accento e, se vuoi, lascia che i negozi scelgano il proprio.

![Pagina di un negozio con il modulo della chiave, le vendite recenti e i giochi](../images/store.jpg)

<details>
<summary><b>Tutte le funzioni del negozio</b></summary>

**Account**

- Al posto della copertina di Steam puoi usare una tua immagine o un breve video.
- Aggiungi un secondo accesso ai giochi che lo chiedono. Per un gioco scelto da Steam viene suggerita la piattaforma giusta.
- Il codice di ogni accesso può arrivare via email, da un'app 2FA come Google Authenticator, in entrambi i modi o non esserci. La chiave segreta 2FA si può leggere da un'immagine del codice QR.
- Un gioco può essere aperto a tutti o solo con la propria chiave. Puoi lasciare una nota al cliente.
- Puoi scaricare tutti gli account in JSON. Il file contiene le password in chiaro, quindi conservalo al sicuro.

**Chiavi**

- Metti un tuo prefisso davanti alle chiavi e scaricale in un file TXT.
- Una chiave può contenere da 1 a 10 giochi. La durata parte quando il cliente la usa per la prima volta.
- Cerca per chiave o per gioco e filtra tra attive, non usate, scadute e disattivate.
- Cambia un gioco, aggiungine un altro, disattiva una chiave o azzera l'attesa e il conteggio dei codici. Vedi anche il primo e l'ultimo uso e l'ultimo indirizzo IP.

**Clienti e vendite**

- Ogni segnalazione ha uno stato: nuova, in corso o risolta.
- Attiva una delle cinque campagne già pronte o scrivi un tuo annuncio.
- La tua pagina mostra le vendite recenti, i giochi in evidenza, le recensioni che aggiungi e un catalogo con ricerca.

</details>

### Per i tuoi rivenditori

I rivenditori si candidano con un codice di invito che vale una sola volta. Dopo la tua approvazione hanno un proprio pannello, una pagina, chiavi e clienti. Decidi tu:

- quali account possono vendere e quante chiavi possono generare per ognuno
- quante chiavi possono generare in totale
- il loro livello: bronzo, argento o oro. Un account può essere riservato da un certo livello in su.

![Impostazioni di un rivenditore: livello, quota di chiavi e accesso agli account](../images/dealer.jpg)

### Per il proprietario del sito

- **Negozi:** Vedi ogni negozio con le sue chiavi e i suoi clienti. Puoi disattivare il pannello di un negozio; le chiavi vendute continuano a funzionare.
- **Clienti:** Cerca i clienti di un negozio e regala loro delle chiavi.
- **Avvisi:** Scrivi a tutti i negozi, o anche ai clienti.
- **Piattaforme:** Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox e PlayStation sono già pronte. Puoi aggiungerne altre.
- **Aspetto:** Imposta nome, logo e fuso orario in [`.env`](../configuration.md).

### In dieci lingue

| La stessa pagina in tre lingue | Modifica dei testi nel pannello |
|---|---|
| ![Pagina iniziale su tre telefoni, in tedesco, arabo e cinese](../images/languages.jpg) | ![Pagina del pannello in cui si modificano i testi spagnoli](../images/texts.jpg) |

Italiano, inglese, turco, tedesco, francese, spagnolo, portoghese, russo, arabo e cinese sono inclusi. Le pagine in arabo vanno da destra a sinistra. Nel pannello puoi:

- cambiare tutti i testi del sito
- scegliere quali lingue possono usare i visitatori e quale vedono i nuovi
- aggiungere una lingua e tradurla nella pagina o in un file

Gli aggiornamenti non cancellano le tue modifiche.

## Provalo sul tuo computer

Ti servono PHP 8.3 o successivo, Composer e Node.js 22 o successivo. Non serve un server di database.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` fa qualche domanda. Scrivi la tua email e per il resto accetta le risposte proposte. Poi dai un'occhiata:

| Per vedere | Fai così |
|---|---|
| La pagina del cliente | Apri http://localhost:8000 e inserisci la chiave `NOVA-DEMO` |
| Il pannello di un negozio | Esegui `php artisan guard:login-link nova@example.com` e apri il link |
| Il pannello di un rivenditore | Lo stesso comando con `pixel@example.com` |
| Le pagine del proprietario | Lo stesso comando con l'email inserita durante l'installazione |
| Un cliente con un regalo | Nella pagina del cliente accedi come `demo` con la password `demo-password` |

Gli account dimostrativi sono inventati, quindi non arriva nessun codice via email. I codici 2FA di Grand Theft Auto V ed EA SPORTS FC 25 funzionano.

## Installa

LatthGuard gira su un normale server con PHP o con Docker. La [guida all'installazione](../installation.md) spiega entrambi, passo dopo passo. In breve, con Docker:

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

In `.env` metti in `APP_URL` l'indirizzo che le persone apriranno e in `DB_PASSWORD` una nuova password. Poi:

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

L'ultimo comando mostra un link che apre il tuo pannello. Sono supportati SQLite, MySQL e MariaDB. Non servono cron job né processi per le code.

Per mostrare il sito in italiano ai nuovi visitatori, metti `APP_LOCALE=it` in `.env` oppure scegli l'italiano come lingua predefinita nel pannello.

| Comando | Cosa fa |
|---|---|
| `php artisan guard:install` | Chiede le impostazioni, prepara il database e crea il negozio principale |
| `php artisan guard:login-link <email>` | Mostra un link per accedere al pannello. Vale una sola volta, per 10 minuti |
| `php artisan guard:reencrypt` | Cifra le password salvate con un nuovo `APP_KEY`. Prima metti quello vecchio in `APP_PREVIOUS_KEYS` |

## Quali accessi funzionano?

Un gioco può avere uno o due accessi, per esempio prima Steam e poi EA. Molti account possono condividere una casella.

| Piattaforma | Codice via email | App 2FA |
|---|---|---|
| Steam | Sì, trovato tramite il nome utente nella mail | No, l'app di Steam usa un altro tipo di codice |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Sì, trovato tramite l'indirizzo a cui arriva la mail | Sì |
| Xbox, PlayStation e le piattaforme che aggiungi | No | Sì |

![Un gioco con due accessi: prima Steam, poi EA con il proprio codice](../images/two-logins.jpg)

**Buono a sapersi:** Un codice di Rockstar, EA o Ubisoft può anche confermare una nuova password o un nuovo indirizzo email, e né la mail né l'app 2FA mostrano la differenza. Compila "Massimo di codici per accesso" quando generi chiavi per questi giochi.

## Quali caselle funzionano?

| Provider | Come si collega |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | Con una password per le app |
| GMX, Zoho, Web.de e [molti altri](../configuration.md#login-code-mailboxes) | Con la password o una password per le app, a seconda del provider |
| Il tuo dominio | Il server di posta degli hosting più comuni viene trovato da solo. Puoi [aggiungerne altri](../configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Accedi sulla pagina di Microsoft. Il proprietario [lo configura una volta](../configuration.md#outlook-and-hotmail) |
| Proton | Non supportato |

IMAP deve essere attivo nella casella, tranne che per Microsoft.

## API

Collega il tuo shop o il tuo bot Discord: elencare i giochi, generare una chiave, aggiungere un gioco a una chiave e ottenere i dati dell'account e i codici di accesso. Limiti e attese sono gli stessi del sito. La chiave API si crea nel pannello e si può limitare a un dominio.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

Tutte le richieste sono nella [documentazione dell'API](../api.md).

## Sicurezza

- **Cifrato:** Le password degli account e delle caselle e le chiavi segrete 2FA sono cifrate nel database. Delle chiavi API viene salvato solo un hash.
- **Nessuna password per il pannello:** Un codice di sei cifre arriva via email e scade dopo 3 minuti.
- **Negozi separati:** Ogni negozio raggiunge solo i propri dati. I test aprono ogni pagina come visitatore, cliente, negozio e rivenditore.
- **Tentativi limitati:** Non si possono provare chiavi, accessi e API all'infinito. Gli script di altri siti sono bloccati.
- **Testato:** Ogni modifica gira su PHP 8.3 e 8.4 con SQLite e MySQL, e si controllano segreti trapelati e pacchetti vulnerabili.

## Documentazione

| Pagina | Cosa contiene |
|---|---|
| [Installazione](../installation.md) | Server, Docker, aggiornamenti e backup |
| [Configurazione](../configuration.md) | Tutte le impostazioni in `.env` |
| [Domini dei negozi](../custom-domain.md) | Sottodomini e dominio proprio di un negozio |
| [API](../api.md) | Richieste e risposte |
| [Contribuire](../../CONTRIBUTING.md) | Sviluppo, test e [come aggiungere una lingua](../../CONTRIBUTING.md#texts-and-languages) |
| [Sicurezza](../../SECURITY.md) | Come segnalare un problema di sicurezza |

Queste pagine sono in inglese.

LatthGuard è realizzato con Laravel 12, Tailwind CSS e Alpine.js.

Hai trovato un errore o hai un'idea? [Apri una issue](https://github.com/Latth/latth-guard/issues).

## Team di sviluppo

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="../images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>Responsabile dello sviluppo</b>
<br>
Architettura, prodotto principale e nuove funzioni
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="../images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>Responsabile sicurezza e manutenzione</b>
<br>
Correzioni di sicurezza, aggiornamenti e manutenzione continua
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## Prima di usarlo

LatthGuard non è affiliato a Valve, Rockstar Games o altre aziende, né è approvato da loro. Steam e Steam Guard sono marchi di Valve Corporation.

Molte piattaforme limitano nei loro termini la condivisione o la vendita degli account. È tua responsabilità che l'uso che ne fai rispetti quei termini e la legge.

## Licenza

[MIT](../../LICENSE)
