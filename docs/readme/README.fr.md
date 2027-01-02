<div align="center">

<img src="../../public/favicon.svg" width="80" alt="">

# LatthGuard

**Vendez l'accès à des comptes de jeux sans envoyer les codes de connexion à la main.**

Votre client saisit une clé, voit le compte et obtient le code de connexion à toute heure, sans rien vous demander.<br>LatthGuard fonctionne avec Steam, Rockstar, EA, Ubisoft et Epic Games. Il est gratuit, open source et installé sur votre propre serveur.

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![Licence MIT](https://img.shields.io/badge/license-MIT-ffc845)](../../LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](../../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · **Français** · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [العربية](README.ar.md) · [简体中文](README.zh.md)

[Comment ça marche](#comment-ça-marche) · [Fonctionnalités](#fonctionnalités) · [Essayer](#essayer-sur-votre-ordinateur) · [Installer](#installer) · [Documentation](#documentation)

![Page d'accueil : le client saisit une clé](../images/home.jpg)

</div>

## Comment ça marche

1. **Vous ajoutez un compte :** le jeu, le nom d'utilisateur, le mot de passe, et la boîte mail ou la clé secrète 2FA d'où vient le code de connexion.
2. **Vous générez une clé** et l'envoyez à votre client.
3. **Votre client saisit la clé,** se connecte au jeu et appuie sur un bouton quand le jeu demande un code.

Pour un compte Steam, cela se passe ainsi :

```mermaid
sequenceDiagram
    actor C as Client
    participant L as LatthGuard
    participant M as Boîte mail
    C->>L: Saisit la clé
    L-->>C: Nom d'utilisateur et mot de passe
    C->>L: Demande le code de connexion
    L->>M: Cherche le dernier mail Steam Guard
    M-->>L: Mail avec le code
    L-->>C: Seulement le code
```

Le client ne voit jamais la boîte mail ni la clé secrète 2FA. Les mails de Steam et d'Epic Games qui permettraient de prendre le compte, comme une réinitialisation du mot de passe, sont ignorés. Rockstar, EA et Ubisoft n'indiquent pas dans le mail à quoi sert un code : [limitez le nombre de codes](#quelles-connexions-fonctionnent-) pour ces jeux.

## Pour qui ?

| Rôle | Ce qu'il peut faire |
|---|---|
| **Client** | Ouvrir un jeu avec une clé, obtenir des codes de connexion, récupérer ses cadeaux et signaler un problème |
| **Boutique** | Ajouter des comptes, générer des clés, suivre les ventes et les signalements, avoir sa propre page |
| **Revendeur** | Vendre les jeux de votre boutique sous son propre nom, dans les limites que vous fixez |
| **Propriétaire** | Gérer tout le site : boutiques, revendeurs, annonces, plateformes et langues |

## Fonctionnalités

### Pour vos clients

| Page du compte | Jeux et cadeaux |
|---|---|
| ![Page du compte avec la jaquette, la note de la boutique, le nom d'utilisateur et le mot de passe](../images/account.jpg) | ![Les jeux d'un client et un jeu offert à récupérer](../images/rewards.jpg) |

- **Sans inscription.** Une clé suffit pour voir le nom d'utilisateur, le mot de passe, la date de fin et votre note.
- **Des codes jour et nuit.** Les codes de Steam, Rockstar, EA, Ubisoft et Epic Games viennent de la boîte mail du compte. Les codes 2FA sont calculés sur-le-champ.
- **Jeux à deux connexions.** GTA V sur Steam demande aussi un compte Rockstar, et FC 25 un compte EA. La page présente les deux en étapes numérotées, chacune avec son bouton de code.
- **Plusieurs jeux sur une clé.** Vous choisissez les jeux, ou le client les choisit dans votre catalogue.
- **Des cadeaux.** Avec « 5 achetés, 1 offert », les clients voient combien de jeux il leur reste à acheter et récupèrent eux-mêmes le jeu offert.
- **De l'aide en cas de problème.** Le client choisit un problème dans une liste et le décrit. Le signalement vous parvient avec la clé et le jeu.
- **Toutes les clés au même endroit.** Les clients qui le souhaitent créent un compte avec un nom d'utilisateur et un mot de passe. Aucune adresse e-mail n'est demandée.

### Pour votre boutique

| Tableau de bord | Génération de clés |
|---|---|
| ![Tableau de bord de la boutique avec les chiffres de vente](../images/panel.jpg) | ![Formulaire de génération de clés](../images/keys.jpg) |

- **Comptes :** Cherchez un jeu sur Steam : son nom et sa jaquette se remplissent. Enregistrez une boîte mail une fois et utilisez-la pour plusieurs comptes.
- **Clés :** Générez jusqu'à 1 000 clés à la fois. Vous fixez le nombre de jeux, la durée, l'attente entre deux codes et le nombre maximal de codes par connexion.
- **Ventes :** Voyez les meilleures ventes, l'activité récente et les signalements ouverts sur une seule page.
- **Votre propre page :** Votre nom, votre logo et vos contacts sur `/your-store`, sur un sous-domaine ou sur [votre propre domaine](../custom-domain.md).
- **Quatre thèmes :** Sobre, Scène, Arène et Vitrine changent l'apparence de toutes les pages que voient vos clients. Choisissez-en un dans le panneau, réglez sa couleur d'accent et, si vous le voulez, laissez les boutiques choisir le leur.

![Page d'une boutique avec le formulaire de clé, les ventes récentes et les jeux](../images/store.jpg)

<details>
<summary><b>Toutes les fonctionnalités de la boutique</b></summary>

**Comptes**

- À la place de la jaquette Steam, vous pouvez utiliser votre propre image ou une courte vidéo.
- Ajoutez une deuxième connexion à un jeu qui en demande une. Pour un jeu choisi sur Steam, la bonne plateforme est proposée.
- Le code de chaque connexion peut arriver par e-mail, venir d'une application 2FA comme Google Authenticator, des deux, ou ne pas exister. La clé secrète 2FA peut être lue sur une image du QR code.
- Un jeu peut être ouvert à tous ou seulement avec sa propre clé. Vous pouvez laisser une note au client.
- Vous pouvez télécharger tous les comptes en JSON. Le fichier contient les mots de passe en clair : gardez-le en lieu sûr.

**Clés**

- Ajoutez votre propre préfixe aux clés et téléchargez-les dans un fichier TXT.
- Une clé peut contenir de 1 à 10 jeux. Sa durée commence quand le client l'utilise pour la première fois.
- Cherchez par clé ou par jeu, et filtrez les clés actives, inutilisées, expirées ou désactivées.
- Changez un jeu, ajoutez-en un autre, désactivez une clé, ou remettez à zéro son attente et son nombre de codes. Vous voyez aussi la première et la dernière utilisation, ainsi que la dernière adresse IP.

**Clients et ventes**

- Chaque signalement a un statut : nouveau, en cours ou résolu.
- Activez l'une des cinq campagnes prêtes à l'emploi, ou rédigez votre propre annonce.
- Votre page montre les ventes récentes, les jeux mis en avant, les avis que vous ajoutez et un catalogue avec recherche.

</details>

### Pour vos revendeurs

Les revendeurs s'inscrivent avec un code d'invitation à usage unique. Une fois acceptés, ils ont leur propre panneau, leur page, leurs clés et leurs clients. Vous décidez :

- quels comptes ils peuvent vendre, et combien de clés ils peuvent générer pour chacun
- combien de clés ils peuvent générer au total
- leur niveau : bronze, argent ou or. Un compte peut être réservé à partir d'un certain niveau.

![Réglages d'un revendeur : niveau, quota de clés et accès aux comptes](../images/dealer.jpg)

### Pour le propriétaire du site

- **Boutiques :** Voyez chaque boutique avec ses clés et ses clients. Vous pouvez couper le panneau d'une boutique ; les clés vendues continuent de fonctionner.
- **Clients :** Recherchez les clients d'une boutique et offrez-leur des clés.
- **Annonces :** Écrivez à toutes les boutiques, ou aussi aux clients.
- **Plateformes :** Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox et PlayStation sont déjà là. Vous pouvez en ajouter d'autres.
- **Apparence :** Réglez votre nom, votre logo et votre fuseau horaire dans [`.env`](../configuration.md).

### En dix langues

| La même page en trois langues | Modification des textes dans le panneau |
|---|---|
| ![Page d'accueil sur trois téléphones, en allemand, en arabe et en chinois](../images/languages.jpg) | ![Page du panneau où l'on modifie les textes espagnols](../images/texts.jpg) |

Le français, l'anglais, le turc, l'allemand, l'espagnol, le portugais, l'italien, le russe, l'arabe et le chinois sont inclus. Les pages en arabe se lisent de droite à gauche. Dans le panneau, vous pouvez :

- modifier tous les textes du site
- choisir les langues proposées aux visiteurs, et celle que voient les nouveaux visiteurs
- ajouter une langue, et la traduire sur la page ou dans un fichier

Les mises à jour n'effacent pas vos modifications.

## Essayer sur votre ordinateur

Il vous faut PHP 8.3 ou plus récent, Composer et Node.js 22 ou plus récent. Aucun serveur de base de données n'est nécessaire.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` pose quelques questions. Saisissez votre adresse e-mail et acceptez les réponses proposées pour le reste. Puis faites le tour :

| Pour voir | Faites ceci |
|---|---|
| La page du client | Ouvrez http://localhost:8000 et saisissez la clé `NOVA-DEMO` |
| Le panneau d'une boutique | Lancez `php artisan guard:login-link nova@example.com` et ouvrez le lien |
| Le panneau d'un revendeur | La même commande avec `pixel@example.com` |
| Les pages du propriétaire | La même commande avec l'adresse e-mail saisie pendant l'installation |
| Un client avec un cadeau | Sur la page du client, connectez-vous en tant que `demo` avec le mot de passe `demo-password` |

Les comptes de démonstration sont inventés, donc aucun code n'arrive par e-mail. Les codes 2FA de Grand Theft Auto V et d'EA SPORTS FC 25 fonctionnent.

## Installer

LatthGuard fonctionne sur un serveur classique avec PHP ou avec Docker. Le [guide d'installation](../installation.md) explique les deux, étape par étape. En bref, avec Docker :

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

Dans `.env`, mettez dans `APP_URL` l'adresse que les gens ouvriront, et dans `DB_PASSWORD` un nouveau mot de passe. Ensuite :

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

La dernière commande affiche un lien qui ouvre votre panneau. SQLite, MySQL et MariaDB sont pris en charge. Aucune tâche cron ni aucun worker de file d'attente n'est nécessaire.

Pour que les nouveaux visiteurs voient le site en français, mettez `APP_LOCALE=fr` dans `.env` ou choisissez le français comme langue par défaut dans le panneau.

| Commande | Ce qu'elle fait |
|---|---|
| `php artisan guard:install` | Demande les réglages, prépare la base de données et crée la boutique principale |
| `php artisan guard:login-link <email>` | Affiche un lien de connexion au panneau. Il fonctionne une seule fois, pendant 10 minutes |
| `php artisan guard:reencrypt` | Chiffre les mots de passe enregistrés avec un nouveau `APP_KEY`. Mettez d'abord l'ancien dans `APP_PREVIOUS_KEYS` |

## Quelles connexions fonctionnent ?

Un jeu peut avoir une ou deux connexions, par exemple Steam puis EA. Plusieurs comptes peuvent partager une boîte mail.

| Plateforme | Code par e-mail | Application 2FA |
|---|---|---|
| Steam | Oui, trouvé grâce au nom d'utilisateur dans le mail | Non, l'application Steam utilise un autre type de code |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Oui, trouvé grâce à l'adresse à laquelle le mail est envoyé | Oui |
| Xbox, PlayStation et les plateformes que vous ajoutez | Non | Oui |

![Un jeu à deux connexions : d'abord Steam, puis EA avec son propre code](../images/two-logins.jpg)

**Bon à savoir :** Un code Rockstar, EA ou Ubisoft peut aussi confirmer un nouveau mot de passe ou une nouvelle adresse e-mail, et ni le mail ni l'application 2FA ne montrent la différence. Remplissez « Nombre maximal de codes par connexion » quand vous générez des clés pour ces jeux.

## Quelles boîtes mail fonctionnent ?

| Fournisseur | Comment la connecter |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | Avec un mot de passe d'application |
| GMX, Zoho, Web.de et [bien d'autres](../configuration.md#login-code-mailboxes) | Avec le mot de passe ou un mot de passe d'application, selon le fournisseur |
| Votre propre domaine | Le serveur de messagerie des hébergeurs courants est trouvé automatiquement. Vous pouvez [en ajouter d'autres](../configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Vous vous connectez sur la page de Microsoft. Le propriétaire [configure cela une fois](../configuration.md#outlook-and-hotmail) |
| Proton | Non pris en charge |

IMAP doit être activé dans la boîte mail, sauf pour Microsoft.

## API

Connectez votre boutique en ligne ou votre bot Discord : lister les jeux, générer une clé, ajouter un jeu à une clé, obtenir les informations d'un compte et ses codes de connexion. Les limites et les attentes sont les mêmes que sur le site. Vous créez la clé d'API dans le panneau et pouvez la limiter à un domaine.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

Toutes les requêtes sont dans la [documentation de l'API](../api.md).

## Sécurité

- **Chiffré :** Les mots de passe des comptes et des boîtes mail et les clés secrètes 2FA sont chiffrés dans la base de données. Des clés d'API, seule une empreinte (hash) est conservée.
- **Pas de mot de passe pour le panneau :** Un code à six chiffres arrive par e-mail et expire après 3 minutes.
- **Boutiques séparées :** Chaque boutique n'accède qu'à ses propres données. Des tests ouvrent chaque page en tant que visiteur, client, boutique et revendeur.
- **Essais limités :** On ne peut pas essayer sans fin des clés, des connexions ou l'API. Les scripts d'autres sites sont bloqués.
- **Testé :** Chaque modification est exécutée sur PHP 8.3 et 8.4 avec SQLite et MySQL, et on y recherche les secrets divulgués et les paquets vulnérables.

## Documentation

| Page | Contenu |
|---|---|
| [Installation](../installation.md) | Serveur, Docker, mises à jour et sauvegardes |
| [Configuration](../configuration.md) | Tous les réglages de `.env` |
| [Domaines des boutiques](../custom-domain.md) | Sous-domaines et domaine propre à une boutique |
| [API](../api.md) | Requêtes et réponses |
| [Contribuer](../../CONTRIBUTING.md) | Développement, tests et [ajout d'une langue](../../CONTRIBUTING.md#texts-and-languages) |
| [Sécurité](../../SECURITY.md) | Comment signaler une faille de sécurité |

Ces pages sont en anglais.

LatthGuard est construit avec Laravel 12, Tailwind CSS et Alpine.js.

Un bug ou une idée ? [Ouvrez une issue](https://github.com/Latth/latth-guard/issues).

## Équipe de développement

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="../images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>Responsable du développement</b>
<br>
Architecture, cœur du produit et nouvelles fonctionnalités
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="../images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>Responsable sécurité et maintenance</b>
<br>
Correctifs de sécurité, mises à jour et maintenance continue
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## Avant de l'utiliser

LatthGuard n'est ni affilié à Valve, Rockstar Games ou une autre entreprise, ni approuvé par elles. Steam et Steam Guard sont des marques de Valve Corporation.

De nombreuses plateformes limitent le partage ou la vente de comptes dans leurs conditions. Il vous appartient de vérifier que votre usage respecte ces conditions et la loi.

## Licence

[MIT](../../LICENSE)
