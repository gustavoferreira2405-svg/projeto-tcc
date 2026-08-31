# Gestão da Produção, Rastreabilidade e Custos em Agroindústrias

Sistema web para pequenas e médias agroindústrias (polpa de frutas, laticínios,
açúcar mascavo) gerirem a produção de forma integrada.

## A regra de ouro

**Um único registro operacional — o lançamento do lote de produção — gera
automaticamente todas as demais informações gerenciais.**

Não existe tela de lançamento manual de indicadores, rendimento, desperdício ou
custos. Tudo é derivado do lote.

Isso é visível na própria API: o único verbo de escrita de dados operacionais é
`POST /api/lotes`. Rastreabilidade, custos e indicadores são exclusivamente de
leitura.

```
                    ┌─────────────────────────┐
                    │   REGISTRO DO LOTE      │  ← única entrada de dados
                    │  (produção + MP + custo)│
                    └────────────┬────────────┘
                                 │  deriva
          ┌──────────────────────┼──────────────────────┐
          ▼                      ▼                      ▼
   Rastreabilidade         Gestão de custos       Painel gerencial
   montante/jusante     custo total e unitário     6 indicadores
```

## O que este sistema não é

- Não é um ERP.
- Não faz controle operacional de estoque (sem saldos, sem entradas e saídas
  independentes, sem alertas de reposição). O consumo de matéria-prima é
  **derivado** do lote, não controlado.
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

As duas camadas são desacopladas: o front conversa com o back **apenas** pela
API REST.

## Estrutura do repositório

```
projeto-tcc/
├─ backend/    API Laravel (regras de negócio e dados)
├─ frontend/   SPA Vue (interface)
└─ docs/       modelo de dados, contrato da API e fórmulas dos indicadores
```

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

- [`docs/modelo-dados.md`](docs/modelo-dados.md) — DER e dicionário de dados
- [`docs/api.md`](docs/api.md) — contrato REST
- [`docs/indicadores.md`](docs/indicadores.md) — as fórmulas dos 6 indicadores

## Testes

```bash
cd backend
php artisan test
```

## Etapas de construção

| Etapa | Escopo | Situação |
|---|---|---|
| 1 | Setup, autenticação, modelo de dados, navegação | ✅ concluída |
| 2 | Cadastros: produtos, matérias-primas, fornecedores | ✅ concluída |
| 3 | Produção e Controle de Lotes (a entrada única) | ✅ concluída |
| 4 | Rastreabilidade montante e jusante | ✅ concluída |
| 5 | Gestão de custos | ✅ concluída |
| 6 | Painel gerencial: 6 indicadores, gráficos e relatórios | ✅ concluída |
| 7 | Usuários, auditoria, usabilidade e acessibilidade | ✅ concluída |
