<div align="center">

<img src="../../public/favicon.svg" width="80" alt="">

# LatthGuard

**出售游戏账号的使用权，不用再手动发送登录验证码。**

客户输入密钥，就能看到账号，并随时自己获取登录验证码，不用再来问你。<br>LatthGuard 支持 Steam、Rockstar、EA、Ubisoft 和 Epic Games，免费、开源，运行在你自己的服务器上。

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![MIT 许可证](https://img.shields.io/badge/license-MIT-ffc845)](../../LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](../../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [العربية](README.ar.md) · **简体中文**

[工作原理](#工作原理) · [功能](#功能) · [试用](#在你的电脑上试用) · [安装](#安装) · [文档](#文档)

![首页：客户输入密钥](../images/home.jpg)

</div>

## 工作原理

1. **你添加一个账号**：游戏、用户名、密码，以及登录验证码来源的邮箱或 2FA 密钥。
2. **你生成一个密钥**，发给客户。
3. **客户输入密钥**，登录游戏，在游戏要求验证码时按一下按钮。

以 Steam 账号为例，流程如下：

```mermaid
sequenceDiagram
    actor C as 客户
    participant L as LatthGuard
    participant M as 邮箱
    C->>L: 输入密钥
    L-->>C: 用户名和密码
    C->>L: 请求登录验证码
    L->>M: 查找最新的 Steam Guard 邮件
    M-->>L: 含验证码的邮件
    L-->>C: 只有验证码
```

客户永远看不到邮箱和 2FA 密钥。Steam 和 Epic Games 发来的、可能导致账号被夺走的邮件（例如重置密码）会被跳过。Rockstar、EA 和 Ubisoft 不会在邮件里说明验证码的用途，所以请为这些游戏[限制验证码数量](#支持哪些登录)。

## 适合谁使用？

| 角色 | 可以做什么 |
|---|---|
| **客户** | 用密钥打开游戏、获取登录验证码、领取礼物、反馈问题 |
| **店铺** | 添加账号、生成密钥、查看销售和问题反馈，并拥有自己的页面 |
| **经销商** | 在你设定的限额内，以自己的名义出售你店铺的游戏 |
| **站长** | 管理整个网站：店铺、经销商、公告、平台和语言 |

## 功能

### 面向你的客户

| 账号页面 | 游戏和礼物 |
|---|---|
| ![账号页面，包含封面、店铺留言、用户名和密码](../images/account.jpg) | ![客户的游戏和一份待领取的免费游戏](../images/rewards.jpg) |

- **无需注册。** 只要有密钥，就能看到用户名、密码、到期日期和你的留言。
- **全天候获取验证码。** Steam、Rockstar、EA、Ubisoft 和 Epic Games 的验证码来自账号的邮箱，2FA 验证码当场计算。
- **需要两次登录的游戏。** Steam 上的 GTA V 还需要 Rockstar 账号，FC 25 还需要 EA 账号。页面会把两者显示为带编号的步骤，每一步都有自己的验证码按钮。
- **一个密钥，多款游戏。** 由你选择游戏，或让客户从你的目录中挑选。
- **礼物。** 在“买 5 送 1”活动中，客户能看到还差几款游戏，并自己领取免费的那一款。
- **遇到问题有帮助。** 客户从列表中选择问题并加以描述，反馈会连同密钥和游戏一起发给你。
- **所有密钥集中在一处。** 愿意的客户可以用用户名和密码创建账号，不需要提供邮箱。

### 面向你的店铺

| 面板 | 生成密钥 |
|---|---|
| ![显示销售数据的店铺面板](../images/panel.jpg) | ![生成密钥的表单](../images/keys.jpg) |

- **账号**：在 Steam 上搜索游戏，名称和封面会自动填好。邮箱只需保存一次，就能用于多个账号。
- **密钥**：一次最多生成 1,000 个密钥。游戏数量、有效期、两次验证码之间的等待时间和每个登录的验证码上限都由你设定。
- **销售**：在一个页面上查看畅销游戏、最近动态和未处理的问题反馈。
- **自己的页面**：你的名称、徽标和联系方式显示在 `/your-store`、子域名或[你自己的域名](../custom-domain.md)上。
- **四个主题**：简约、舞台、竞技场和橱窗会改变客户看到的所有页面的外观。在面板中选择一个并设置强调色，也可以让商店选择自己的主题。

![店铺页面，包含密钥表单、最近销售和游戏](../images/store.jpg)

<details>
<summary><b>店铺的全部功能</b></summary>

**账号**

- 除了 Steam 封面，你也可以使用自己的图片或短视频。
- 为需要第二个账号的游戏添加第二个登录。从 Steam 选择游戏时，会自动建议合适的平台。
- 每个登录的验证码可以来自邮件、Google Authenticator 之类的 2FA 应用、两者兼用，或者不需要。2FA 密钥可以从二维码图片中读取。
- 游戏可以对所有人开放，也可以只凭专属密钥打开。你可以给客户留言。
- 你可以把所有账号下载为 JSON。文件中的密码是明文，请妥善保管。

**密钥**

- 为密钥加上自己的前缀，并下载为 TXT 文件。
- 一个密钥可以包含 1 到 10 款游戏。有效期从客户首次使用时开始计算。
- 按密钥或游戏搜索，并筛选有效、未使用、已过期和已停用的密钥。
- 更换游戏、添加游戏、停用密钥，或重置等待时间和验证码次数。你还能看到首次和最近一次使用的时间，以及最近的 IP 地址。

**客户和销售**

- 每条反馈都有状态：新建、处理中或已解决。
- 从五个现成的活动中启用一个，或者自己写公告。
- 你的页面会显示最近销售、推荐游戏、你添加的评价，以及可搜索的目录。

</details>

### 面向你的经销商

经销商使用一次性邀请码申请。你批准后，他们会有自己的面板、页面、密钥和客户。由你决定：

- 他们可以出售哪些账号，每个账号可以生成多少密钥
- 他们总共可以生成多少密钥
- 他们的等级：青铜、白银或黄金。账号可以只对某个等级及以上开放。

![经销商设置：等级、密钥配额和账号权限](../images/dealer.jpg)

### 面向站长

- **店铺**：查看每家店铺及其密钥和客户。你可以关闭某家店铺的面板，它已售出的密钥仍然可用。
- **客户**：查找某家店铺的客户，并赠送密钥。
- **公告**：向所有店铺发布公告，也可以同时发给客户。
- **平台**：Steam、Rockstar、EA App、Ubisoft Connect、Epic Games、Xbox 和 PlayStation 已经内置，你还可以添加其他平台。
- **外观**：在 [`.env`](../configuration.md) 中设置名称、徽标和时区。

### 支持十种语言

| 同一页面的三种语言 | 在面板中编辑文本 |
|---|---|
| ![三部手机上的首页，分别为德语、阿拉伯语和中文](../images/languages.jpg) | ![在面板中编辑西班牙语文本的页面](../images/texts.jpg) |

内置中文、英语、土耳其语、德语、法语、西班牙语、葡萄牙语、意大利语、俄语和阿拉伯语。阿拉伯语页面从右向左排列。在面板中你可以：

- 修改网站上的任何文本
- 选择访客可以使用哪些语言，以及新访客看到哪种语言
- 添加语言，并在页面上或文件中翻译

更新不会清除你的修改。

## 在你的电脑上试用

你需要 PHP 8.3 或更高版本、Composer 和 Node.js 22 或更高版本。不需要数据库服务器。

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`composer setup` 会问几个问题。填写你的邮箱，其余的接受建议答案即可。然后四处看看：

| 想看什么 | 怎么做 |
|---|---|
| 客户页面 | 打开 http://localhost:8000 并输入密钥 `NOVA-DEMO` |
| 店铺的面板 | 运行 `php artisan guard:login-link nova@example.com` 并打开链接 |
| 经销商的面板 | 同一命令，换成 `pixel@example.com` |
| 站长的页面 | 同一命令，换成你在安装时填写的邮箱 |
| 有礼物的客户 | 在客户页面用 `demo` 和密码 `demo-password` 登录 |

演示账号是虚构的，所以不会有验证码通过邮件送达。Grand Theft Auto V 和 EA SPORTS FC 25 的 2FA 验证码可以使用。

## 安装

LatthGuard 可以运行在带有 PHP 的普通服务器上，也可以用 Docker 运行。[安装指南](../installation.md)对两种方式都有逐步说明。用 Docker 的简要步骤：

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

在 `.env` 中，把 `APP_URL` 设为大家要打开的地址，把 `DB_PASSWORD` 设为新密码。然后：

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

最后一条命令会显示一个链接，用来打开你的面板。支持 SQLite、MySQL 和 MariaDB。不需要定时任务，也不需要队列进程。

要让新访客看到中文网站，请在 `.env` 中设置 `APP_LOCALE=zh`，或在面板中把中文设为默认语言。

| 命令 | 作用 |
|---|---|
| `php artisan guard:install` | 询问设置、准备数据库并创建主店铺 |
| `php artisan guard:login-link <email>` | 显示登录面板的链接。只能使用一次，10 分钟内有效 |
| `php artisan guard:reencrypt` | 用新的 `APP_KEY` 加密已保存的密码。请先把旧的填入 `APP_PREVIOUS_KEYS` |

## 支持哪些登录？

一款游戏可以有一个或两个登录，例如先 Steam 再 EA。多个账号可以共用一个邮箱。

| 平台 | 邮件验证码 | 2FA 应用 |
|---|---|---|
| Steam | 支持，通过邮件中的用户名识别 | 不支持，Steam 应用使用另一种验证码 |
| Rockstar, EA App, Ubisoft Connect, Epic Games | 支持，通过收件地址识别 | 支持 |
| Xbox、PlayStation 和你添加的平台 | 不支持 | 支持 |

![有两个登录的游戏：先 Steam，再用单独的验证码登录 EA](../images/two-logins.jpg)

**请注意**：Rockstar、EA 或 Ubisoft 的验证码也可以用来确认新密码或新邮箱地址，而邮件和 2FA 应用都不会显示区别。为这些游戏生成密钥时，请填写“每个登录的验证码上限”。

## 支持哪些邮箱？

| 服务商 | 连接方式 |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | 使用应用专用密码 |
| GMX、Zoho、Web.de 和[更多服务商](../configuration.md#login-code-mailboxes) | 视服务商而定，使用密码或应用专用密码 |
| 你自己的域名 | 常见主机商的邮件服务器会自动找到，你也可以[添加其他服务器](../configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | 你在 Microsoft 的页面上登录。站长需要[设置一次](../configuration.md#outlook-and-hotmail) |
| Proton | 不支持 |

除 Microsoft 外，邮箱必须开启 IMAP。

## API

连接你的网店或 Discord 机器人：列出游戏、生成密钥、为密钥添加游戏、获取账号信息和登录验证码。限额和等待时间与网站上相同。API 密钥在面板中创建，并且可以限制为只用于一个域名。

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

所有请求见 [API 文档](../api.md)。

## 安全

- **加密**：账号密码、邮箱密码和 2FA 密钥在数据库中加密保存。API 密钥只保存哈希值。
- **面板没有密码**：六位验证码通过邮件发送，3 分钟后失效。
- **店铺相互隔离**：每家店铺只能访问自己的数据。测试会以访客、客户、店铺和经销商的身份打开每个页面。
- **限制尝试次数**：密钥、登录和 API 都不能无限次尝试。来自其他网站的脚本会被拦截。
- **经过测试**：每次改动都会在 PHP 8.3 和 8.4 上用 SQLite 和 MySQL 运行，并检查是否有泄露的机密和存在漏洞的软件包。

## 文档

| 页面 | 内容 |
|---|---|
| [安装](../installation.md) | 服务器、Docker、更新和备份 |
| [配置](../configuration.md) | `.env` 中的所有设置 |
| [店铺域名](../custom-domain.md) | 子域名和店铺自己的域名 |
| [API](../api.md) | 请求和响应 |
| [参与贡献](../../CONTRIBUTING.md) | 开发、测试和[添加语言](../../CONTRIBUTING.md#texts-and-languages) |
| [安全](../../SECURITY.md) | 如何报告安全问题 |

这些页面为英文。

LatthGuard 使用 Laravel 12、Tailwind CSS 和 Alpine.js 构建。

发现错误或有想法？[提交 issue](https://github.com/Latth/latth-guard/issues)。

## 开发团队

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="../images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>开发负责人</b>
<br>
架构、核心产品与新功能
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="../images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>安全与维护负责人</b>
<br>
安全漏洞修复、版本更新与日常维护
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## 使用之前

LatthGuard 与 Valve、Rockstar Games 或任何其他公司没有关联，也未获得其认可。Steam 和 Steam Guard 是 Valve Corporation 的商标。

许多平台在条款中限制共享或出售账号。你的使用是否符合这些条款和法律，由你自己负责。

## 许可证

[MIT](../../LICENSE)
