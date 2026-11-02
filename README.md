# Gestão da Produção, Rastreabilidade e Custos em Agroindústrias

Sistema web para pequenas e médias agroindústrias (polpa de frutas, laticínios,
açúcar mascavo) gerirem a produção de forma integrada.

## A regra de ouro

**Dois registros operacionais. O recebimento da matéria-prima e o lançamento
do lote de produção. Geram automaticamente todas as demais informações
gerenciais.**

O recebimento não pode ser derivado da produção: comprar matéria-prima é um
evento anterior e externo a ela. Sem ele, o saldo de estoque não teria primeiro
termo. Estoque é, por definição, entradas menos saídas.

Não existe tela de lançamento manual de indicadores, rendimento, desperdício ou
custos. Tudo é derivado dos dois registros.

O módulo de custos apura **apenas o custo direto de matéria-prima**. Quantidade
consumida × preço pago no recebimento. Mão de obra, energia e água estão fora de
propósito: só chegariam a um lote por critério de rateio, o que exigiria um
lançamento paralelo. Ver `docs/indicadores.md`, indicador 5.

Isso é visível na própria API: os únicos verbos de escrita de dados
operacionais são `POST /api/recebimentos` e `POST /api/lotes`.
Rastreabilidade, estoque, custos e indicadores são exclusivamente de leitura —
cada um tem um teste que confirma que `POST` devolve 405.

```
     ┌──────────────────────┐        ┌──────────────────────┐
     │    RECEBIMENTO       │        │  REGISTRO DO LOTE    │
     │  (entrada de MP)     │───────▶│ (produção + consumo) │
     └──────────┬───────────┘        └──────────┬───────────┘
                │                               │
                └───────────────┬───────────────┘
                                │  deriva
       ┌───────────────┬────────┴────────┬────────────────┐
       ▼               ▼                 ▼                ▼
   Estoque      Rastreabilidade   Custo de MP      Painel gerencial
  saldo e        montante e        total e por      6 indicadores
  alertas         jusante            unidade
```

## O que este sistema não é

- Não é um ERP.
- Não mantém estoque como controle paralelo: o saldo é **derivado** do que foi
  recebido menos o que os lotes consumiram, calculado a cada consulta. Não há
  tabela de movimentação nem lançamento de entrada e saída.
- Não controla estoque de **produto acabado**: isso exigiria registrar a
  expedição, que está fora do escopo. Sem ela o saldo só cresceria.
- Não usa QR Code nem etiquetagem: a rastreabilidade é ancorada no número do lote.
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
└─ docs/       modelo de dados, contrato da API e fórmulas dos indicadores
```

Para montar o projeto em um computador novo, o passo a passo completo está em
[docs/montar-em-outra-maquina.md](docs/montar-em-outra-maquina.md), incluindo a
restauração do banco com os dados usados na documentação.

## Pré-requisitos

| Software | Versão mínima | Verificar com |
|---|---|---|
| PHP | 8.3 | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 20.19+ | `node -v` |
| PostgreSQL | 15+ | `psql --version` |
| Git | 2.x | `git --version` |

O PHP precisa das extensões `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`,
`fileinfo`, `curl`, `zip` e `bcmath` habilitadas no `php.ini`.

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

Crie as tabelas e carregue os dados de exemplo:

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

Criados pelo seeder. Senha de todos: `senha123`.

| Perfil | E-mail | O que pode fazer |
|---|---|---|
| Administrador | `admin@polpadovale.com.br` | Tudo, incluindo usuários e exclusão de lotes |
| Gestor | `gestor@polpadovale.com.br` | Cadastros, lotes e todas as consultas |
| Operador | `operador@polpadovale.com.br` | Registra e consulta lotes |

> Estas credenciais existem apenas para desenvolvimento. Antes de qualquer uso
> real, troque as senhas e remova os usuários de exemplo.

O banco versionado em `backup/` traz um usuário diferente destes, porque foi
ajustado para demonstração. Ao restaurar o backup, o login é o que está em
[docs/montar-em-outra-maquina.md](docs/montar-em-outra-maquina.md).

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

## Documentação

- [`docs/modelo-dados.md`](docs/modelo-dados.md). DER e dicionário de dados
- [`docs/api.md`](docs/api.md). Contrato REST
- [`docs/indicadores.md`](docs/indicadores.md). As fórmulas dos 6 indicadores

## Testes

```bash
cd backend
php artisan test
```

## Limitações conhecidas

- **IP de quem acessa, atrás de um proxy.** O servidor não confia em nenhum proxy e usa o
  endereço da conexão direta. Atrás do nginx do Docker, ele vê o IP do contêiner do nginx;
  sem Docker, pelo `vite preview` ou pelo túnel, vê 127.0.0.1. Por isso os limites por IP
  (cadastro, "esqueci a senha" e redefinir a senha) valem para todas as pessoas juntas, o
  limite do login, que junta e-mail e IP, passa a valer só por e-mail, e a auditoria grava o
  IP do proxy, não o de quem acessou. Será revisto quando o Docker estiver instalado e antes
  de qualquer hospedagem real, confiando só no proxy certo: confiar no proxy errado deixaria
  qualquer pessoa trocar o próprio IP.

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
