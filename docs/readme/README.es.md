<div align="center">

<img src="../../public/favicon.svg" width="80" alt="">

# LatthGuard

**Vende acceso a cuentas de juegos sin enviar códigos de acceso a mano.**

Tu cliente introduce una clave, ve la cuenta y obtiene el código de acceso a cualquier hora, sin preguntarte.<br>LatthGuard funciona con Steam, Rockstar, EA, Ubisoft y Epic Games. Es gratis, de código abierto y se instala en tu propio servidor.

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![Licencia MIT](https://img.shields.io/badge/license-MIT-ffc845)](../../LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](../../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · **Español** · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [العربية](README.ar.md) · [简体中文](README.zh.md)

[Cómo funciona](#cómo-funciona) · [Funciones](#funciones) · [Pruébalo](#pruébalo-en-tu-ordenador) · [Instalar](#instalar) · [Documentación](#documentación)

![Página de inicio: el cliente introduce una clave](../images/home.jpg)

</div>

## Cómo funciona

1. **Añades una cuenta:** el juego, el usuario, la contraseña y el buzón o la clave secreta 2FA de donde sale el código de acceso.
2. **Generas una clave** y se la envías a tu cliente.
3. **Tu cliente introduce la clave,** entra en el juego y pulsa un botón cuando el juego pide un código.

Con una cuenta de Steam, funciona así:

```mermaid
sequenceDiagram
    actor C as Cliente
    participant L as LatthGuard
    participant M as Buzón
    C->>L: Introduce la clave
    L-->>C: Usuario y contraseña
    C->>L: Pide el código de acceso
    L->>M: Busca el último correo de Steam Guard
    M-->>L: Correo con el código
    L-->>C: Solo el código
```

El cliente nunca ve el buzón ni la clave secreta 2FA. Se omiten los correos de Steam y Epic Games que permitirían quedarse con la cuenta, como el de restablecer la contraseña. Rockstar, EA y Ubisoft no dicen en el correo para qué es un código, así que [limita el número de códigos](#qué-accesos-funcionan) en esos juegos.

## ¿Para quién es?

| Rol | Qué puede hacer |
|---|---|
| **Cliente** | Abrir un juego con una clave, obtener códigos de acceso, recoger regalos e informar de un problema |
| **Tienda** | Añadir cuentas, generar claves, seguir las ventas y los informes, y tener su propia página |
| **Distribuidor** | Vender los juegos de tu tienda con su propio nombre, dentro de los límites que fijes |
| **Propietario** | Gestionar todo el sitio: tiendas, distribuidores, avisos, plataformas e idiomas |

## Funciones

### Para tus clientes

| Página de la cuenta | Juegos y regalos |
|---|---|
| ![Página de la cuenta con la portada, la nota de la tienda, el usuario y la contraseña](../images/account.jpg) | ![Los juegos de un cliente y un juego gratis por recoger](../images/rewards.jpg) |

- **Sin registro.** Basta una clave para ver el usuario, la contraseña, la fecha de fin y tu nota.
- **Códigos de día y de noche.** Los códigos de Steam, Rockstar, EA, Ubisoft y Epic Games llegan del buzón de la cuenta. Los códigos 2FA se calculan al momento.
- **Juegos con dos accesos.** GTA V en Steam pide además una cuenta de Rockstar, y FC 25 una de EA. La página muestra las dos como pasos numerados, cada uno con su botón de código.
- **Varios juegos en una clave.** Tú eliges los juegos, o el cliente los elige en tu catálogo.
- **Regalos.** Con «compra 5 y llévate 1 gratis», los clientes ven cuántos juegos les faltan y recogen ellos mismos el juego gratis.
- **Ayuda con los problemas.** El cliente elige un problema de una lista y lo describe. El informe te llega con la clave y el juego.
- **Todas las claves en un solo lugar.** Quien quiera puede crear una cuenta con usuario y contraseña. No se pide correo electrónico.

### Para tu tienda

| Panel | Generar claves |
|---|---|
| ![Panel de la tienda con cifras de ventas](../images/panel.jpg) | ![Formulario para generar claves](../images/keys.jpg) |

- **Cuentas:** Busca un juego en Steam y su nombre y portada se rellenan solos. Guarda un buzón una vez y úsalo en muchas cuentas.
- **Claves:** Genera hasta 1.000 claves de una vez. Tú fijas el número de juegos, la duración, la espera entre dos códigos y el máximo de códigos por acceso.
- **Ventas:** Mira los más vendidos, la actividad reciente y los informes abiertos en una sola página.
- **Tu propia página:** Tu nombre, tu logotipo y tus enlaces de contacto en `/your-store`, en un subdominio o en [tu propio dominio](../custom-domain.md).
- **Cuatro temas:** Sencillo, Escenario, Arena y Escaparate cambian el aspecto de todas las páginas que ven tus clientes. Elige uno en el panel, decide su color de acento y, si quieres, deja que las tiendas elijan el suyo.

![Página de una tienda con el formulario de la clave, las ventas recientes y los juegos](../images/store.jpg)

<details>
<summary><b>Todas las funciones de la tienda</b></summary>

**Cuentas**

- En lugar de la portada de Steam, puedes usar tu propia imagen o un vídeo corto.
- Añade un segundo acceso a los juegos que lo piden. Si eliges el juego en Steam, se sugiere la plataforma correcta.
- El código de cada acceso puede llegar por correo, salir de una aplicación 2FA como Google Authenticator, de ambas formas o no existir. La clave secreta 2FA se puede leer de una imagen del código QR.
- Un juego puede estar abierto a todos o solo con su propia clave. Puedes dejar una nota al cliente.
- Puedes descargar todas las cuentas en JSON. El archivo contiene las contraseñas sin cifrar, así que guárdalo en un lugar seguro.

**Claves**

- Pon tu propio prefijo a las claves y descárgalas en un archivo TXT.
- Una clave puede tener de 1 a 10 juegos. Su duración empieza cuando el cliente la usa por primera vez.
- Busca por clave o por juego, y filtra por activas, sin usar, caducadas y desactivadas.
- Cambia un juego, añade otro, desactiva una clave o reinicia su espera y su número de códigos. También ves el primer y el último uso y la última dirección IP.

**Clientes y ventas**

- Cada informe tiene un estado: nuevo, en curso o resuelto.
- Activa una de las cinco campañas ya preparadas o escribe tu propio anuncio.
- Tu página muestra las ventas recientes, los juegos destacados, las reseñas que añades y un catálogo con buscador.

</details>

### Para tus distribuidores

Los distribuidores se apuntan con un código de invitación de un solo uso. Cuando los apruebas, tienen su propio panel, página, claves y clientes. Tú decides:

- qué cuentas pueden vender y cuántas claves pueden generar para cada una
- cuántas claves pueden generar en total
- su nivel: bronce, plata u oro. Una cuenta se puede reservar a partir de un nivel.

![Ajustes de un distribuidor: nivel, cuota de claves y acceso a las cuentas](../images/dealer.jpg)

### Para el propietario del sitio

- **Tiendas:** Mira cada tienda con sus claves y clientes. Puedes desactivar el panel de una tienda; las claves que ha vendido siguen funcionando.
- **Clientes:** Busca a los clientes de una tienda y dales claves de regalo.
- **Avisos:** Escribe a todas las tiendas, o también a los clientes.
- **Plataformas:** Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox y PlayStation ya están listas. Puedes añadir otras.
- **Aspecto:** Pon tu nombre, tu logotipo y tu zona horaria en [`.env`](../configuration.md).

### En diez idiomas

| La misma página en tres idiomas | Edición de los textos en el panel |
|---|---|
| ![Página de inicio en tres teléfonos, en alemán, árabe y chino](../images/languages.jpg) | ![Página del panel donde se editan los textos en español](../images/texts.jpg) |

Incluye español, inglés, turco, alemán, francés, portugués, italiano, ruso, árabe y chino. Las páginas en árabe van de derecha a izquierda. En el panel puedes:

- cambiar todos los textos del sitio
- elegir qué idiomas pueden escoger los visitantes y cuál ven los nuevos
- añadir un idioma y traducirlo en la página o en un archivo

Las actualizaciones no borran tus cambios.

## Pruébalo en tu ordenador

Necesitas PHP 8.3 o posterior, Composer y Node.js 22 o posterior. No hace falta un servidor de base de datos.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` hace unas preguntas. Escribe tu correo y acepta las respuestas sugeridas en el resto. Después, echa un vistazo:

| Para ver | Haz esto |
|---|---|
| La página del cliente | Abre http://localhost:8000 e introduce la clave `NOVA-DEMO` |
| El panel de una tienda | Ejecuta `php artisan guard:login-link nova@example.com` y abre el enlace |
| El panel de un distribuidor | El mismo comando con `pixel@example.com` |
| Las páginas del propietario | El mismo comando con el correo que escribiste durante la instalación |
| Un cliente con un regalo | En la página del cliente, entra como `demo` con la contraseña `demo-password` |

Las cuentas de demostración son inventadas, así que no llega ningún código por correo. Los códigos 2FA de Grand Theft Auto V y EA SPORTS FC 25 funcionan.

## Instalar

LatthGuard funciona en un servidor normal con PHP o con Docker. La [guía de instalación](../installation.md) explica ambas opciones paso a paso. En resumen, con Docker:

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

En `.env`, pon en `APP_URL` la dirección que abrirá la gente y en `DB_PASSWORD` una contraseña nueva. Después:

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

El último comando muestra un enlace que abre tu panel. Son compatibles SQLite, MySQL y MariaDB. No necesitas tareas cron ni procesos de cola.

Para que los nuevos visitantes vean el sitio en español, pon `APP_LOCALE=es` en `.env` o elige el español como idioma predeterminado en el panel.

| Comando | Qué hace |
|---|---|
| `php artisan guard:install` | Pregunta los ajustes, prepara la base de datos y crea la tienda principal |
| `php artisan guard:login-link <email>` | Muestra un enlace para entrar en el panel. Funciona una sola vez, durante 10 minutos |
| `php artisan guard:reencrypt` | Cifra las contraseñas guardadas con un `APP_KEY` nuevo. Pon antes el anterior en `APP_PREVIOUS_KEYS` |

## ¿Qué accesos funcionan?

Un juego puede tener uno o dos accesos, por ejemplo primero Steam y luego EA. Muchas cuentas pueden compartir un buzón.

| Plataforma | Código por correo | Aplicación 2FA |
|---|---|---|
| Steam | Sí, se encuentra por el usuario que aparece en el correo | No, la aplicación de Steam usa otro tipo de código |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Sí, se encuentra por la dirección a la que se envía el correo | Sí |
| Xbox, PlayStation y las plataformas que añadas | No | Sí |

![Un juego con dos accesos: primero Steam y luego EA con su propio código](../images/two-logins.jpg)

**Conviene saberlo:** Un código de Rockstar, EA o Ubisoft también puede confirmar una contraseña o una dirección de correo nuevas, y ni el correo ni la aplicación 2FA muestran la diferencia. Rellena «Máximo de códigos por acceso» cuando generes claves para estos juegos.

## ¿Qué buzones funcionan?

| Proveedor | Cómo se conecta |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | Con una contraseña de aplicación |
| GMX, Zoho, Web.de y [muchos más](../configuration.md#login-code-mailboxes) | Con la contraseña o una contraseña de aplicación, según el proveedor |
| Tu propio dominio | El servidor de correo de los proveedores habituales se encuentra automáticamente. Puedes [añadir otros](../configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Inicias sesión en la página de Microsoft. El propietario [lo configura una vez](../configuration.md#outlook-and-hotmail) |
| Proton | No compatible |

IMAP debe estar activado en el buzón, excepto con Microsoft.

## API

Conecta tu tienda en línea o tu bot de Discord: listar los juegos, generar una clave, añadir un juego a una clave y obtener los datos de la cuenta y los códigos de acceso. Los límites y las esperas son los mismos que en el sitio. La clave de API se crea en el panel y puedes limitarla a un dominio.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

Todas las peticiones están en la [documentación de la API](../api.md).

## Seguridad

- **Cifrado:** Las contraseñas de las cuentas y de los buzones y las claves secretas 2FA se guardan cifradas en la base de datos. De las claves de API solo se guarda un hash.
- **Sin contraseña para el panel:** Llega por correo un código de seis cifras que caduca a los 3 minutos.
- **Tiendas separadas:** Cada tienda solo accede a sus propios datos. Las pruebas abren todas las páginas como visitante, cliente, tienda y distribuidor.
- **Intentos limitados:** No se pueden probar claves, accesos ni la API sin fin. Se bloquean los scripts de otros sitios.
- **Probado:** Cada cambio se ejecuta en PHP 8.3 y 8.4 con SQLite y MySQL, y se buscan secretos filtrados y paquetes vulnerables.

## Documentación

| Página | Qué contiene |
|---|---|
| [Instalación](../installation.md) | Servidor, Docker, actualizaciones y copias de seguridad |
| [Configuración](../configuration.md) | Todos los ajustes de `.env` |
| [Dominios de las tiendas](../custom-domain.md) | Subdominios y el dominio propio de una tienda |
| [API](../api.md) | Peticiones y respuestas |
| [Contribuir](../../CONTRIBUTING.md) | Desarrollo, pruebas y [cómo añadir un idioma](../../CONTRIBUTING.md#texts-and-languages) |
| [Seguridad](../../SECURITY.md) | Cómo informar de un problema de seguridad |

Estas páginas están en inglés.

LatthGuard está hecho con Laravel 12, Tailwind CSS y Alpine.js.

¿Has encontrado un error o tienes una idea? [Abre una issue](https://github.com/Latth/latth-guard/issues).

## Equipo de desarrollo

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="../images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>Responsable de desarrollo</b>
<br>
Arquitectura, producto principal y nuevas funciones
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="../images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>Responsable de seguridad y mantenimiento</b>
<br>
Correcciones de seguridad, actualizaciones y mantenimiento continuo
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## Antes de usarlo

LatthGuard no está afiliado a Valve, Rockstar Games ni ninguna otra empresa, ni cuenta con su respaldo. Steam y Steam Guard son marcas de Valve Corporation.

Muchas plataformas restringen en sus condiciones compartir o vender cuentas. Es responsabilidad tuya que el uso que hagas cumpla esas condiciones y la ley.

## Licencia

[MIT](../../LICENSE)
