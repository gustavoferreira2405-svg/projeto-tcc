# Gestão da Produção, Rastreabilidade e Custos em Agroindústrias

Sistema web para pequenas e médias agroindústrias (polpa de frutas, laticínios,
açúcar mascavo) gerirem a produção de forma integrada.

## A regra de ouro

**Três registros operacionais. O recebimento da matéria-prima, o lote de
produção e a expedição. Geram automaticamente todas as demais informações
gerenciais.**

O recebimento não pode ser derivado da produção: comprar matéria-prima é um
evento anterior e externo a ela. Sem ele, o saldo de estoque não teria primeiro
termo. Estoque é, por definição, entradas menos saídas. Pelo mesmo motivo, a
expedição registra a saída do produto acabado para o cliente: sem ela, o saldo
do produto acabado só cresceria e a rastreabilidade pararia no lote.

O lote de produção é o fio condutor: nele a matéria-prima recebida vira produto,
e é por ele que se chega à rastreabilidade, ao custo e aos indicadores.

Não existe tela de lançamento manual de indicadores, rendimento, desperdício ou
custos. Tudo é derivado dos três registros.

O módulo de custos apura **apenas o custo direto de matéria-prima**. Quantidade
consumida × preço pago no recebimento. Mão de obra, energia e água estão fora de
propósito: só chegariam a um lote por critério de rateio, o que exigiria um
lançamento paralelo. No sistema, o cálculo aparece no Painel, em "Como cada
número é calculado", no item Custo de matéria-prima.

Isso é visível na própria API: os registros operacionais só são criados por
`POST /api/recebimentos` (a importação da nota fiscal, `POST /api/recebimentos/nfe`,
cria os mesmos recebimentos), `POST /api/lotes` e `POST /api/expedicoes`.
Rastreabilidade, estoque, custos e indicadores são exclusivamente de leitura.
Cada um tem um teste que confirma que `POST` devolve 405.

```
  ┌────────────────────┐    ┌────────────────────┐    ┌────────────────────┐
  │    RECEBIMENTO     │    │  LOTE DE PRODUÇÃO  │    │     EXPEDIÇÃO      │
  │  (entrada de MP)   │───▶│(produção + consumo)│───▶│ (saída ao cliente) │
  └─────────┬──────────┘    └─────────┬──────────┘    └─────────┬──────────┘
            │                         │                         │
            └─────────────────────────┼─────────────────────────┘
                                      │  deriva
        ┌─────────────────┬───────────┴─────────┬──────────────────┐
        ▼                 ▼                     ▼                  ▼
     Estoque       Rastreabilidade         Custo de MP     Painel gerencial
  MP e produto       montante e            total e por       6 indicadores
    acabado,           jusante               unidade
   com alertas
```

As etiquetas com QR Code também não criam registro: levam para o papel o código
do recebimento e o do lote, e a leitura pela câmera só encontra o registro que
já existe.

## O que o sistema faz

- **Conta e acesso:** criar a conta com os dados da empresa, entrar, esqueci a
  senha e minha conta; três níveis de acesso (funcionário, gerente e
  administrador), usuários e auditoria.
- **Cadastros:** produtos, matérias-primas, fornecedores e clientes.
- **Registros:** recebimentos (digitados ou importados do XML da NF-e), lotes de
  produção e expedições.
- **Conferência de valores:** no recebimento, o preço aparece na unidade da
  matéria-prima e o formulário mostra o total da entrada. Quando a quantidade, o
  preço ou a validade do recebimento, ou o rendimento do lote, fogem muito do
  histórico da empresa, o sistema pede para conferir antes de salvar, e a
  confirmação fica na auditoria.
- **Etiquetas com QR Code:** a do recebimento e a do lote, em PDF para folha A4
  de etiquetas adesivas, lidas pela câmera ou pelo código digitado no registro
  do lote, na expedição e na rastreabilidade.
- **Consultas:** estoque de matéria-prima e de produto acabado, com alertas de
  estoque mínimo e de validade; rastreabilidade por lote, por matéria-prima
  (recall) e por cliente; custo de matéria-prima.
- **Gestão:** painel com seis indicadores, gráficos e exportação; relatório de
  rastreabilidade do lote e resumo da produção do período em PDF; planilhas CSV.
- **Produtos em destaque:** o comparativo do painel tem 10 lugares. O gerente
  marca até 10 produtos com "Destacar no painel", no cadastro, e eles entram
  primeiro; os lugares que sobram vão para os que mais saíram para os clientes, e
  o resto aparece somado numa linha embaixo do gráfico. O filtro "Em destaque",
  no painel e no custo de matéria-prima, mostra só os produtos marcados.
- **Central de ajuda:** primeiros passos, guias passo a passo, perguntas frequentes
  e glossário, com busca. Cada pessoa vê só o que o nível dela pode fazer, e a
  caixa "Como funciona" de cada tela leva ao guia da tarefa.

## O que este sistema não é

- Não é um ERP.
- Não mantém estoque como controle paralelo: o saldo é **derivado** e calculado
  a cada consulta. O da matéria-prima é o que foi recebido menos o que os lotes
  consumiram; o do produto acabado é o que os lotes produziram menos o que as
  expedições levaram. Não há tabela de movimentação nem lançamento de entrada e
  saída.
- Não tem modelo para impressora térmica nem página pública para o consumidor:
  as etiquetas saem em PDF, na folha A4 de etiquetas adesivas, e o QR Code só
  identifica o registro, sem link.
- Não trata preço de venda nem margem de lucro.

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Back-end | Laravel 13 (PHP 8.4), API REST em JSON |
| Front-end | Vue 3 (Composition API) + Vite, SPA |
| Estado / rotas / HTTP | Pinia, Vue Router, Axios |
| Banco de dados | PostgreSQL 17 |
| Autenticação | Laravel Sanctum (token para SPA) |
| Gráficos | Chart.js via vue-chartjs |
| Contêineres | Docker e Docker Compose |

As duas camadas são desacopladas: o front conversa com o back **apenas** pela
API REST.

## Estrutura do repositório

```
projeto-tcc/
├─ backend/    API Laravel (regras de negócio e dados)
├─ frontend/   SPA Vue (interface)
└─ docs/       figuras do artigo, registros das etapas e testes de ponta a ponta
```

Para montar o projeto em um computador novo, siga [Rodar com Docker](#rodar-com-docker)
ou, sem Docker, os [Pré-requisitos](#pré-requisitos) e o [Setup](#setup). Para usar os
dados da documentação, restaure um dos bancos de `backup/`, como explicado em
[Usuários de exemplo](#usuários-de-exemplo).

## Pré-requisitos

| Software | Versão mínima | Verificar com |
|---|---|---|
| PHP | 8.3 | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 20.19+ | `node -v` |
| PostgreSQL | 15+ | `psql --version` |
| Git | 2.x | `git --version` |

O PHP precisa das extensões `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`,
`fileinfo`, `curl`, `zip`, `bcmath` e `gd` habilitadas no `php.ini`. O `gd` desenha
o QR Code das etiquetas.

<details>
<summary><strong>Instalação no Windows (winget)</strong></summary>

```powershell
winget install --id PostgreSQL.PostgreSQL.17 -e
winget install --id OpenJS.NodeJS.LTS -e
winget install --id Git.Git -e
```

O pacote de PHP do winget costuma ficar desatualizado em relação ao ZIP oficial.
Se `winget install PHP.PHP.8.4` falhar com erro 404, baixe o ZIP
*non-thread-safe* de <https://windows.php.net/download/>, extraia em
`C:\dev\php84`, copie `php.ini-development` para `php.ini`, descomente
`extension_dir = "ext"` e as extensões listadas acima, e acrescente a pasta ao
PATH do usuário.

</details>

## Rodar com Docker

O sistema roda em três contêineres, descritos em `docker-compose.yml`:

| Contêiner | O que roda |
|---|---|
| `banco` | PostgreSQL 17, com os dados num volume (`dados-do-banco`) |
| `api` | A API Laravel em PHP 8.4 com Apache |
| `web` | A interface Vue já compilada, servida pelo Nginx, que também repassa `/api` para a API |

Com o Docker Desktop instalado e aberto, e o `backend/.env` preenchido:

```bash
docker compose --env-file backend/.env up -d --build
```

Ou dê dois cliques em `iniciar-docker.bat`. O sistema abre em <http://localhost:8080>.

Na primeira subida, a API cria as tabelas e, se o banco estiver vazio, carrega os dados de demonstração. As senhas e a chave do Laravel vêm do `backend/.env` na hora de rodar; o arquivo não entra nas imagens.

Para desligar: `docker compose --env-file backend/.env down`. Os dados continuam no volume; `down -v` apaga o volume e recomeça do zero.

## Setup

### 1. Banco de dados

```bash
psql -U postgres -c "CREATE DATABASE agroindustria_tcc WITH ENCODING 'UTF8' TEMPLATE template0;"
```

Para rodar a suíte de testes, crie também o banco de testes:

```bash
psql -U postgres -c "CREATE DATABASE agroindustria_tcc_test WITH ENCODING 'UTF8' TEMPLATE template0;"
```

### 2. Back-end

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Ajuste as credenciais do banco no `.env`:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=agroindustria_tcc
DB_USERNAME=postgres
DB_PASSWORD=sua_senha
```

Para criar os usuários de exemplo, preencha antes as senhas `SEED_SENHA_*` no `.env`
(veja [Usuários de exemplo](#usuários-de-exemplo)). Crie as tabelas e carregue os dados
de exemplo:

```bash
php artisan migrate --seed
```

Suba a API:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

### 3. Front-end

Em outro terminal:

```bash
cd frontend
npm install
npm run dev
```

Acesse <http://localhost:5173>.

Em desenvolvimento o Vite repassa `/api` para `http://127.0.0.1:8000`, então não
há problema de CORS. Em produção, aponte `VITE_API_URL` para o domínio da API.

## Usuários de exemplo

O seeder cria um usuário de cada nível, só no ambiente local (`APP_ENV=local`). As senhas
não ficam no código: vêm de `SEED_SENHA_ADMINISTRADOR`, `SEED_SENHA_GERENTE` e
`SEED_SENHA_FUNCIONARIO` no `backend/.env`. O nível com a senha vazia fica sem usuário.

| Nível | E-mail | O que pode fazer |
|---|---|---|
| Administrador | `administrador@polpadovale.com.br` | Tudo, inclusive usuários, níveis de acesso e dados da empresa |
| Gerente | `gerente@polpadovale.com.br` | Registra, corrige e exclui; vê custos, painel, relatórios e auditoria; mantém os cadastros |
| Funcionário | `funcionario@polpadovale.com.br` | Registra recebimentos, lotes e expedições, imprime e lê etiquetas e consulta sem custos; corrige só o que registrou no dia |

Para criar só os usuários num banco que já tem dados, sem apagar nada:

```bash
php artisan db:seed --class=UsuarioSeeder
```

Um e-mail que já existe não é alterado.

> Estes usuários existem apenas para desenvolvimento e demonstração. Antes de qualquer
> uso real, desative-os e crie as contas de verdade.

Os bancos guardados em `backup/` foram gravados durante a construção e trazem só a conta
usada nela, não estes usuários. Para usar um deles, restaure num banco vazio, atualize as
tabelas e crie os usuários de exemplo:

```bash
psql -U postgres -c "CREATE DATABASE agroindustria_tcc WITH ENCODING 'UTF8' TEMPLATE template0;"
psql -U postgres -d agroindustria_tcc -f backup/banco-apresentacao.sql
cd backend
php artisan migrate
php artisan db:seed --class=UsuarioSeeder
```

## Dados de exemplo

O seeder monta uma agroindústria de polpa de frutas com 8 meses de histórico:
4 produtos, 6 matérias-primas, 4 fornecedores e cerca de 96 lotes com
rendimentos realistas por fruta (manga ~62%, acerola ~55%, goiaba ~68%,
caju ~58%). Isso é suficiente para o painel gerencial mostrar séries temporais
e comparativos com significado.

Para recomeçar do zero:

```bash
php artisan migrate:fresh --seed
```

## Ler etiquetas no celular

O navegador só libera a câmera em conexão segura (HTTPS). No computador, o Chrome e o Edge
tratam o `localhost` como seguro, mas o celular não alcança o `localhost` do computador, e o
Safari do iPhone não abre a câmera sem HTTPS. Na demonstração, a conexão segura vem de um
túnel do Cloudflare; numa hospedagem real, vem do certificado do domínio.

> O túnel deixa o sistema acessível pela internet enquanto estiver aberto. Use só na
> demonstração, com os usuários de exemplo, e feche logo depois.

### Com Docker

1. Dê dois cliques em `iniciar-docker.bat` e espere o sistema abrir em <http://localhost:8080>.
2. Instale o `cloudflared`, uma vez só, num terminal:

   ```powershell
   winget install --id Cloudflare.cloudflared
   ```

3. Dê dois cliques em `iniciar-tunel.bat`, ou rode no terminal:

   ```powershell
   cloudflared tunnel --url http://localhost:8080
   ```

4. No meio das mensagens da janela aparece um endereço parecido com
   `https://palavras-sorteadas.trycloudflare.com`. Abra esse endereço no navegador do celular.
5. Para fechar o túnel, aperte Ctrl+C na janela dele ou feche a janela.

O endereço muda cada vez que o túnel abre e não fica gravado em lugar nenhum do sistema. As
etiquetas já impressas continuam valendo, porque o QR Code não guarda endereço.

### Sem Docker

O `npm run dev` (porta 5173) recusa o endereço do túnel. Use a interface compilada, servida
pelo `vite preview` na porta 4173, que aceita os endereços `.trycloudflare.com`
(`allowedHosts` no `frontend/vite.config.js`) e repassa `/api` para a API, como o Vite faz
no desenvolvimento:

1. Num terminal, suba a API:

   ```bash
   cd backend
   php artisan serve --host=127.0.0.1 --port=8000
   ```

2. Em outro terminal, compile e sirva a interface:

   ```bash
   cd frontend
   npm run build
   npm run preview
   ```

3. Abra o túnel com dois cliques em `iniciar-tunel.bat`, que encontra a porta 4173 sozinho,
   ou com `cloudflared tunnel --url http://localhost:4173`.

### No computador

O computador do escritório também lê a etiqueta, se tiver câmera: pelo `localhost`, o Chrome
e o Edge liberam a câmera sem túnel. O uso principal, porém, é o celular ou o tablet na
produção. Sem câmera, digite o código impresso embaixo do QR Code no campo "Ou digite o
código" do mesmo diálogo.

### Roteiro do teste no celular

1. Imprima uma etiqueta de recebimento (em Recebimentos, Imprimir etiqueta na linha) e uma
   de lote (na ficha do lote, Imprimir etiquetas).
2. Abra o túnel e entre pelo celular no endereço `https://...trycloudflare.com`.
3. Entre como funcionário: `funcionario@polpadovale.com.br`, com a senha de
   `SEED_SENHA_FUNCIONARIO` do `backend/.env`.
4. **Registro do lote.** Em Lotes, Registrar lote, toque em Ler etiqueta. Na primeira vez,
   toque em Ligar a câmera e permita a câmera quando o navegador perguntar. Aponte para a
   etiqueta do recebimento: ele entra numa linha de matéria-prima e o cursor vai para a
   quantidade.
5. **Expedição.** Em Expedições, Registrar expedição, leia a etiqueta do lote: o lote entra
   numa linha e o cursor vai para a quantidade.
6. **Rastreabilidade.** Leia a etiqueta do lote: abre a consulta por lote de produção. Leia
   a etiqueta do recebimento: abre o recall por matéria-prima.
7. De volta ao registro do lote, leia a etiqueta do lote: o diálogo explica que ali vai a
   etiqueta do recebimento. Em nenhuma leitura aparece custo para o funcionário.
8. Feche o túnel.

## Documentação

- [`PRODUCT.md`](PRODUCT.md). Para quem é o sistema, o propósito e o que fica fora do escopo
- [`DESIGN.md`](DESIGN.md). O sistema visual da interface
- [`docs/artigo/figuras/04b-modelo-de-dados-completo.png`](docs/artigo/figuras/04b-modelo-de-dados-completo.png).
  O modelo de dados, com as ligações de quem registrou, refeito em 02/11 com o código do
  recebimento; a referência exata são as migrations em `backend/database/migrations`
- As fórmulas dos 6 indicadores ficam no próprio sistema, no Painel, em "Como cada número
  é calculado"
- [Ler etiquetas no celular](#ler-etiquetas-no-celular) e
  [`docs/etiquetas-qrcode`](docs/etiquetas-qrcode/README.md). A leitura pelo túnel, os
  testes de ponta a ponta e as capturas
- [`docs/central-de-ajuda/capturas`](docs/central-de-ajuda/capturas). A central de ajuda de
  cada nível, no computador e no celular, com a busca e um guia aberto

## Testes

Servidor, no banco `agroindustria_tcc_test`:

```bash
cd backend
php artisan test
```

Telas, e o build que confere se a interface compila:

```bash
cd frontend
npm test
npm run build
```

No PowerShell do Windows, use `npm.cmd` no lugar de `npm`, pelo mesmo motivo do
`iniciar-sistema.bat`.

### Testes de ponta a ponta das etiquetas

Dois scripts usam o sistema num navegador, como uma pessoa usaria, numa cópia do banco que é
apagada no fim: um lê as etiquetas com uma câmera falsa e o outro imprime e confere os PDFs.
Precisam do Python com o Playwright e das telas no ar em <http://localhost:5173>:

```bash
python docs/etiquetas-qrcode/leitura_ponta_a_ponta.py
python docs/etiquetas-qrcode/impressao_ponta_a_ponta.py
```

Os pré-requisitos, o que cada um confere e onde ficam os resultados estão em
[`docs/etiquetas-qrcode/README.md`](docs/etiquetas-qrcode/README.md).

## Limitações conhecidas

- **IP de quem acessa, atrás de um proxy.** O servidor não confia em nenhum proxy e usa o
  endereço da conexão direta. Atrás do nginx do Docker, ele vê o IP do contêiner do nginx;
  sem Docker, pelo `vite preview` ou pelo túnel, vê 127.0.0.1. Por isso os limites por IP
  (cadastro, "esqueci a senha" e redefinir a senha) valem para todas as pessoas juntas, o
  limite do login, que junta e-mail e IP, passa a valer só por e-mail, e a auditoria grava o
  IP do proxy, não o de quem acessou. Será revisto quando o Docker estiver instalado e antes
  de qualquer hospedagem real, confiando só no proxy certo: confiar no proxy errado deixaria
  qualquer pessoa trocar o próprio IP.
- **O e-mail não é enviado.** Nesta instalação, `MAIL_MAILER=log` (no `backend/.env` e no
  `backend/.env.example`) grava a mensagem em `backend/storage/logs/laravel.log`, em vez de
  mandá-la pela internet. Para demonstrar "Esqueci minha senha", peça o link na tela, abra
  esse arquivo e procure a última linha que começa com `Criar uma nova senha:`. O endereço
  dessa linha, montado com o `FRONTEND_URL` do `.env` (hoje `http://localhost:5173`), abre a
  tela de nova senha e vale por 60 minutos. Com `npm run dev`, a própria
  tela lembra onde fica o arquivo. Uma instalação real precisa de um servidor de e-mail
  (SMTP), configurado nas variáveis `MAIL_*` do `.env`; isso ainda não foi testado.

## Etapas de construção

| Etapa | Escopo | Situação |
|---|---|---|
| 1 | Setup, autenticação, modelo de dados, navegação | ✅ concluída |
| 2 | Cadastros: produtos, matérias-primas, fornecedores | ✅ concluída |
| 3 | Produção e Controle de Lotes (a entrada única) | ✅ concluída |
| 4 | Rastreabilidade montante e jusante | ✅ concluída |
| 5 | Custo de matéria-prima | ✅ concluída |
| 6 | Painel gerencial: 6 indicadores, gráficos e relatórios | ✅ concluída |
| 7 | Usuários, auditoria, usabilidade e acessibilidade | ✅ concluída |
| 8 | Várias empresas: cada conta é uma agroindústria, com os dados separados | ✅ concluída |
| 9 | Expedição: rastreabilidade até o cliente | ✅ concluída |
| 10 | Recebimento pelo XML da NF-e | ✅ concluída |
| 11 | Níveis de acesso: funcionário, gerente e administrador, com a matriz de permissões | ✅ concluída |
| 12 | Docker: contêineres do banco, da API e da interface | arquivos prontos; falta executar |
| 13 | Etiquetas com QR Code: impressão em folha A4 e leitura pela câmera | ✅ concluída; falta conferir na folha real e no celular |
| 14 | Central de ajuda | ✅ concluída |
