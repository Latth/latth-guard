<div align="center">

<img src="../../public/favicon.svg" width="80" alt="">

# LatthGuard

**Venda acesso a contas de jogos sem enviar códigos de acesso à mão.**

Seu cliente digita uma chave, vê a conta e pega o código de acesso a qualquer hora, sem precisar falar com você.<br>O LatthGuard funciona com Steam, Rockstar, EA, Ubisoft e Epic Games. É gratuito, de código aberto e roda no seu próprio servidor.

[![CI](https://github.com/Latth/latth-guard/actions/workflows/ci.yml/badge.svg)](https://github.com/Latth/latth-guard/actions/workflows/ci.yml)
[![Licença MIT](https://img.shields.io/badge/license-MIT-ffc845)](../../LICENSE)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)

[English](../../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · **Português** · [Italiano](README.it.md) · [Русский](README.ru.md) · [العربية](README.ar.md) · [简体中文](README.zh.md)

[Como funciona](#como-funciona) · [Recursos](#recursos) · [Experimente](#experimente-no-seu-computador) · [Instalar](#instalar) · [Documentação](#documentação)

![Página inicial: o cliente digita uma chave](../images/home.jpg)

</div>

## Como funciona

1. **Você adiciona uma conta:** o jogo, o usuário, a senha e a caixa de e-mail ou a chave secreta 2FA de onde vem o código de acesso.
2. **Você gera uma chave** e envia ao seu cliente.
3. **Seu cliente digita a chave,** entra no jogo e aperta um botão quando o jogo pede um código.

Com uma conta Steam, funciona assim:

```mermaid
sequenceDiagram
    actor C as Cliente
    participant L as LatthGuard
    participant M as Caixa de e-mail
    C->>L: Digita a chave
    L-->>C: Usuário e senha
    C->>L: Pede o código de acesso
    L->>M: Procura o e-mail mais recente do Steam Guard
    M-->>L: E-mail com o código
    L-->>C: Apenas o código
```

O cliente nunca vê a caixa de e-mail nem a chave secreta 2FA. E-mails da Steam e da Epic Games que permitiriam tomar a conta, como o de redefinição de senha, são ignorados. Rockstar, EA e Ubisoft não dizem no e-mail para que serve um código, então [limite o número de códigos](#quais-acessos-funcionam) nesses jogos.

## Para quem é?

| Papel | O que pode fazer |
|---|---|
| **Cliente** | Abrir um jogo com uma chave, pegar códigos de acesso, receber presentes e relatar um problema |
| **Loja** | Adicionar contas, gerar chaves, acompanhar vendas e relatos e ter a própria página |
| **Revendedor** | Vender os jogos da sua loja com o próprio nome, dentro dos limites que você define |
| **Proprietário** | Administrar o site inteiro: lojas, revendedores, avisos, plataformas e idiomas |

## Recursos

### Para seus clientes

| Página da conta | Jogos e presentes |
|---|---|
| ![Página da conta com a capa, o recado da loja, o usuário e a senha](../images/account.jpg) | ![Os jogos de um cliente e um jogo grátis para pegar](../images/rewards.jpg) |

- **Sem cadastro.** Basta uma chave para ver o usuário, a senha, a data de término e o seu recado.
- **Códigos dia e noite.** Os códigos de Steam, Rockstar, EA, Ubisoft e Epic Games vêm da caixa de e-mail da conta. Os códigos 2FA são calculados na hora.
- **Jogos com dois acessos.** O GTA V na Steam também pede uma conta Rockstar, e o FC 25, uma conta EA. A página mostra as duas como passos numerados, cada um com seu botão de código.
- **Vários jogos em uma chave.** Você escolhe os jogos, ou o cliente escolhe no seu catálogo.
- **Presentes.** Com "compre 5 e ganhe 1", os clientes veem quantos jogos faltam e pegam o jogo grátis sozinhos.
- **Ajuda com problemas.** O cliente escolhe um problema em uma lista e o descreve. O relato chega até você com a chave e o jogo.
- **Todas as chaves em um só lugar.** Quem quiser pode criar uma conta com usuário e senha. Nenhum e-mail é pedido.

### Para sua loja

| Painel | Gerar chaves |
|---|---|
| ![Painel da loja com números de vendas](../images/panel.jpg) | ![Formulário para gerar chaves](../images/keys.jpg) |

- **Contas:** Procure um jogo na Steam, e o nome e a capa são preenchidos. Salve uma caixa de e-mail uma vez e use em várias contas.
- **Chaves:** Gere até 1.000 chaves de uma vez. Você define o número de jogos, a duração, a espera entre dois códigos e o máximo de códigos por acesso.
- **Vendas:** Veja os mais vendidos, a atividade recente e os relatos abertos em uma só página.
- **Sua própria página:** Seu nome, seu logotipo e seus links de contato em `/your-store`, em um subdomínio ou no [seu próprio domínio](../custom-domain.md).
- **Quatro temas:** Simples, Palco, Arena e Vitrine mudam a aparência de todas as páginas que seus clientes veem. Escolha um no painel, defina a cor de destaque e, se quiser, deixe as lojas escolherem o próprio tema.

![Página de uma loja com o formulário da chave, vendas recentes e jogos](../images/store.jpg)

<details>
<summary><b>Todos os recursos da loja</b></summary>

**Contas**

- No lugar da capa da Steam, você pode usar sua própria imagem ou um vídeo curto.
- Adicione um segundo acesso aos jogos que pedem um. Para um jogo escolhido na Steam, a plataforma certa é sugerida.
- O código de cada acesso pode chegar por e-mail, vir de um aplicativo 2FA como o Google Authenticator, dos dois jeitos ou não existir. A chave secreta 2FA pode ser lida de uma imagem do QR code.
- Um jogo pode ficar aberto a todos ou só com a própria chave. Você pode deixar um recado para o cliente.
- Você pode baixar todas as contas em JSON. O arquivo contém as senhas em texto puro, então guarde-o em local seguro.

**Chaves**

- Coloque seu próprio prefixo nas chaves e baixe-as em um arquivo TXT.
- Uma chave pode ter de 1 a 10 jogos. A duração começa quando o cliente a usa pela primeira vez.
- Procure por chave ou jogo e filtre por ativas, não usadas, expiradas e desativadas.
- Troque um jogo, adicione outro, desative uma chave ou zere a espera e a contagem de códigos. Você também vê o primeiro e o último uso e o último endereço IP.

**Clientes e vendas**

- Cada relato tem um status: novo, em andamento ou resolvido.
- Ative uma das cinco campanhas prontas ou escreva seu próprio anúncio.
- Sua página mostra vendas recentes, jogos em destaque, as avaliações que você adiciona e um catálogo com busca.

</details>

### Para seus revendedores

Os revendedores se inscrevem com um código de convite de uso único. Depois da sua aprovação, eles têm painel, página, chaves e clientes próprios. Você decide:

- quais contas eles podem vender e quantas chaves podem gerar para cada uma
- quantas chaves podem gerar no total
- o nível deles: bronze, prata ou ouro. Uma conta pode ser reservada a partir de um nível.

![Configurações de um revendedor: nível, cota de chaves e acesso às contas](../images/dealer.jpg)

### Para o proprietário do site

- **Lojas:** Veja cada loja com suas chaves e clientes. Você pode desligar o painel de uma loja; as chaves vendidas continuam funcionando.
- **Clientes:** Procure os clientes de uma loja e dê chaves de presente.
- **Avisos:** Escreva para todas as lojas, ou também para os clientes.
- **Plataformas:** Steam, Rockstar, EA App, Ubisoft Connect, Epic Games, Xbox e PlayStation já vêm prontas. Você pode adicionar outras.
- **Aparência:** Defina seu nome, seu logotipo e seu fuso horário no [`.env`](../configuration.md).

### Em dez idiomas

| A mesma página em três idiomas | Edição dos textos no painel |
|---|---|
| ![Página inicial em três celulares, em alemão, árabe e chinês](../images/languages.jpg) | ![Página do painel onde os textos em espanhol são editados](../images/texts.jpg) |

Português, inglês, turco, alemão, francês, espanhol, italiano, russo, árabe e chinês já vêm incluídos. As páginas em árabe vão da direita para a esquerda. No painel você pode:

- mudar todos os textos do site
- escolher quais idiomas os visitantes podem usar e qual os novos visitantes veem
- adicionar um idioma e traduzi-lo na página ou em um arquivo

As atualizações não apagam suas mudanças.

## Experimente no seu computador

Você precisa do PHP 8.3 ou mais recente, do Composer e do Node.js 22 ou mais recente. Não é preciso um servidor de banco de dados.

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
composer setup
php artisan db:seed --class=DemoSeeder
php artisan serve
```

O `composer setup` faz algumas perguntas. Digite seu e-mail e aceite as respostas sugeridas para o resto. Depois, dê uma olhada:

| Para ver | Faça isto |
|---|---|
| A página do cliente | Abra http://localhost:8000 e digite a chave `NOVA-DEMO` |
| O painel de uma loja | Execute `php artisan guard:login-link nova@example.com` e abra o link |
| O painel de um revendedor | O mesmo comando com `pixel@example.com` |
| As páginas do proprietário | O mesmo comando com o e-mail que você digitou na instalação |
| Um cliente com um presente | Na página do cliente, entre como `demo` com a senha `demo-password` |

As contas de demonstração são inventadas, então nenhum código chega por e-mail. Os códigos 2FA de Grand Theft Auto V e EA SPORTS FC 25 funcionam.

## Instalar

O LatthGuard roda em um servidor comum com PHP ou com Docker. O [guia de instalação](../installation.md) explica os dois, passo a passo. Em resumo, com Docker:

```bash
git clone https://github.com/Latth/latth-guard.git
cd latth-guard
cp .env.example .env
```

No `.env`, coloque em `APP_URL` o endereço que as pessoas vão abrir e em `DB_PASSWORD` uma senha nova. Depois:

```bash
docker compose up -d --build
docker compose exec app php artisan guard:install --skip-env --email=you@example.com
docker compose exec app php artisan guard:login-link you@example.com
```

O último comando mostra um link que abre o seu painel. SQLite, MySQL e MariaDB são compatíveis. Você não precisa de tarefas cron nem de processos de fila.

Para que novos visitantes vejam o site em português, coloque `APP_LOCALE=pt` no `.env` ou escolha o português como idioma padrão no painel.

| Comando | O que faz |
|---|---|
| `php artisan guard:install` | Pergunta as configurações, prepara o banco de dados e cria a loja principal |
| `php artisan guard:login-link <email>` | Mostra um link para entrar no painel. Funciona uma única vez, por 10 minutos |
| `php artisan guard:reencrypt` | Criptografa as senhas salvas com um novo `APP_KEY`. Antes, coloque o antigo em `APP_PREVIOUS_KEYS` |

## Quais acessos funcionam?

Um jogo pode ter um ou dois acessos, por exemplo primeiro Steam e depois EA. Várias contas podem compartilhar uma caixa de e-mail.

| Plataforma | Código por e-mail | Aplicativo 2FA |
|---|---|---|
| Steam | Sim, encontrado pelo usuário que aparece no e-mail | Não, o aplicativo da Steam usa outro tipo de código |
| Rockstar, EA App, Ubisoft Connect, Epic Games | Sim, encontrado pelo endereço para o qual o e-mail é enviado | Sim |
| Xbox, PlayStation e plataformas que você adicionar | Não | Sim |

![Um jogo com dois acessos: primeiro Steam, depois EA com o próprio código](../images/two-logins.jpg)

**Bom saber:** Um código da Rockstar, da EA ou da Ubisoft também pode confirmar uma nova senha ou um novo endereço de e-mail, e nem o e-mail nem o aplicativo 2FA mostram a diferença. Preencha "Máximo de códigos por acesso" ao gerar chaves para esses jogos.

## Quais caixas de e-mail funcionam?

| Provedor | Como conectar |
|---|---|
| Gmail, Yahoo, AOL, iCloud, Yandex, Mail.ru, Fastmail | Com uma senha de app |
| GMX, Zoho, Web.de e [muitos outros](../configuration.md#login-code-mailboxes) | Com a senha ou uma senha de app, dependendo do provedor |
| Seu próprio domínio | O servidor de e-mail das hospedagens comuns é encontrado automaticamente. Você pode [adicionar outros](../configuration.md#login-code-mailboxes) |
| Outlook, Hotmail, Microsoft 365 | Você entra na página da Microsoft. O proprietário [configura isso uma vez](../configuration.md#outlook-and-hotmail) |
| Proton | Não compatível |

O IMAP precisa estar ativado na caixa de e-mail, exceto na Microsoft.

## API

Conecte sua loja virtual ou seu bot do Discord: listar os jogos, gerar uma chave, adicionar um jogo a uma chave e obter os dados da conta e os códigos de acesso. Os limites e as esperas são os mesmos do site. Você cria a chave de API no painel e pode limitá-la a um domínio.

```bash
curl -X POST https://guard.example.com/api/create-key \
  -H "Authorization: Bearer lg_live_..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"account_id": 1, "end_date": 30}'
```

Todas as requisições estão na [documentação da API](../api.md).

## Segurança

- **Criptografado:** As senhas das contas e das caixas de e-mail e as chaves secretas 2FA ficam criptografadas no banco de dados. Das chaves de API, só um hash é guardado.
- **Sem senha no painel:** Um código de seis dígitos chega por e-mail e expira em 3 minutos.
- **Lojas separadas:** Cada loja acessa apenas os próprios dados. Os testes abrem todas as páginas como visitante, cliente, loja e revendedor.
- **Tentativas limitadas:** Não dá para tentar chaves, logins ou a API sem fim. Scripts de outros sites são bloqueados.
- **Testado:** Cada mudança roda em PHP 8.3 e 8.4 com SQLite e MySQL, e passa por uma busca de segredos vazados e pacotes vulneráveis.

## Documentação

| Página | O que tem dentro |
|---|---|
| [Instalação](../installation.md) | Servidor, Docker, atualizações e backups |
| [Configuração](../configuration.md) | Todas as opções do `.env` |
| [Domínios das lojas](../custom-domain.md) | Subdomínios e o domínio próprio de uma loja |
| [API](../api.md) | Requisições e respostas |
| [Contribuir](../../CONTRIBUTING.md) | Desenvolvimento, testes e [como adicionar um idioma](../../CONTRIBUTING.md#texts-and-languages) |
| [Segurança](../../SECURITY.md) | Como relatar um problema de segurança |

Essas páginas estão em inglês.

O LatthGuard é feito com Laravel 12, Tailwind CSS e Alpine.js.

Encontrou um erro ou tem uma ideia? [Abra uma issue](https://github.com/Latth/latth-guard/issues).

## Equipe de desenvolvimento

<table>
<tr>
<td align="center" valign="top" width="50%">
<a href="https://github.com/Latth"><img src="../images/dev-latth.webp" width="400" alt="Latth"></a>
<br><br>
<b>Responsável pelo desenvolvimento</b>
<br>
Arquitetura, produto principal e novos recursos
<br><br>
<a href="https://github.com/Latth"><img src="https://img.shields.io/badge/GitHub-Latth-ffc845?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: Latth"></a>
</td>
<td align="center" valign="top" width="50%">
<a href="https://github.com/1eminozlu"><img src="../images/dev-1eminozlu.webp" width="400" alt="1eminozlu"></a>
<br><br>
<b>Responsável por segurança e manutenção</b>
<br>
Correções de segurança, atualizações e manutenção contínua
<br><br>
<a href="https://github.com/1eminozlu"><img src="https://img.shields.io/badge/GitHub-1eminozlu-8fe0b6?style=for-the-badge&logo=github&logoColor=white&labelColor=0f1719" alt="GitHub: 1eminozlu"></a>
</td>
</tr>
</table>

## Antes de usar

O LatthGuard não é afiliado à Valve, à Rockstar Games ou a qualquer outra empresa, nem endossado por elas. Steam e Steam Guard são marcas da Valve Corporation.

Muitas plataformas restringem em seus termos o compartilhamento ou a venda de contas. É sua responsabilidade garantir que o seu uso cumpra esses termos e a lei.

## Licença

[MIT](../../LICENSE)
