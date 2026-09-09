# Montar o sistema em outra máquina

Roteiro para colocar o projeto rodando em um computador novo, com os
**mesmos dados** que aparecem na documentação e nas capturas de tela.

Tempo estimado: **40 a 60 minutos**, sendo a maior parte espera de download.
Faça isso com antecedência, nunca na hora da apresentação.

---

## O que precisa ser instalado

Nada do sistema é "instalado". O que se instala são as ferramentas que ele
usa para rodar:

| Ferramenta | Papel | Onde fica |
|---|---|---|
| **PostgreSQL 17** | guarda os dados | serviço do Windows, porta 5432 |
| **PHP 8.4** | executa o back-end | pasta própria, ex. `C:\dev\php84` |
| **Composer** | baixa as bibliotecas PHP | global |
| **Node.js 20+** | executa o front-end em desenvolvimento | global |
| **Git** | baixa o código do GitHub | global |

O código do projeto em si vem do GitHub. As bibliotecas de terceiros
(151 MB no total) **não** estão no repositório: são baixadas pelo Composer e
pelo npm, e é por isso que os dois comandos de instalação são necessários.

---

## Passo 1. Instalar as ferramentas

No PowerShell:

```powershell
winget install --id PostgreSQL.PostgreSQL.17 -e
winget install --id OpenJS.NodeJS.LTS -e
winget install --id Git.Git -e
winget install --id Composer.Composer -e
```

Durante a instalação do PostgreSQL, ele pede uma senha para o usuário
`postgres`. **Anote**, porque ela vai no arquivo `.env` mais adiante.

### O PHP é à parte

O pacote de PHP do winget costuma estar desatualizado. Baixe o ZIP
*non-thread-safe* de <https://windows.php.net/download/>, extraia em
`C:\dev\php84` e:

1. Copie `php.ini-development` para `php.ini`
2. Abra o `php.ini` e descomente (tire o `;` do início):

```ini
extension_dir = "ext"
extension=pdo_pgsql
extension=pgsql
extension=mbstring
extension=openssl
extension=fileinfo
extension=curl
extension=zip
extension=bcmath
```

3. Acrescente `C:\dev\php84` ao PATH do usuário

Confira com `php -v`. Precisa dizer 8.3 ou superior.

---

## Passo 2. Baixar o código

```bash
git clone https://github.com/Gustavofsx/projeto-tcc.git C:\dev\projeto-tcc
```

O repositório é privado, então o Git vai pedir autenticação na primeira vez.

---

## Passo 3. Instalar as bibliotecas

```bash
cd C:\dev\projeto-tcc\backend
composer install
```

```bash
cd C:\dev\projeto-tcc\frontend
npm install
```

Os dois juntos baixam cerca de 151 MB. É a etapa mais demorada.

---

## Passo 4. Configurar o back-end

```bash
cd C:\dev\projeto-tcc\backend
copy .env.example .env
php artisan key:generate
```

Abra o `.env` e ajuste o bloco do banco. A senha é a que você anotou na
instalação do PostgreSQL:

```ini
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=agroindustria_tcc
DB_USERNAME=postgres
DB_PASSWORD=a_senha_que_voce_definiu

SANCTUM_TOKEN_EXPIRATION=720
```

---

## Passo 5. O banco de dados

Aqui há **dois caminhos**, e a escolha importa.

### Caminho A — restaurar o backup (recomendado para apresentar)

Traz exatamente os mesmos 6 lotes, 12 recebimentos e os mesmos valores que
aparecem na documentação (custo de matéria-prima de R$ 10.867,30, custo de
R$ 4,5015 por kg).

```bash
psql -U postgres -c "CREATE DATABASE agroindustria_tcc WITH ENCODING 'UTF8' TEMPLATE template0;"
psql -U postgres -d agroindustria_tcc -f C:\dev\projeto-tcc\backup\banco-apresentacao.sql
```

### Caminho B — gerar dados novos

```bash
psql -U postgres -c "CREATE DATABASE agroindustria_tcc WITH ENCODING 'UTF8' TEMPLATE template0;"
cd C:\dev\projeto-tcc\backend
php artisan migrate --seed
```

Funciona, mas o gerador de dados de exemplo usa valores aleatórios: os
números **não** serão os mesmos da documentação. Use este caminho para
desenvolver, não para apresentar.

### Banco de testes

Necessário só se você for rodar `php artisan test`:

```bash
psql -U postgres -c "CREATE DATABASE agroindustria_tcc_test WITH ENCODING 'UTF8' TEMPLATE template0;"
```

---

## Passo 6. Subir o sistema

São **dois servidores**, cada um no seu terminal. Os dois precisam ficar
abertos enquanto o sistema estiver em uso.

Terminal 1, a API:

```bash
cd C:\dev\projeto-tcc\backend
php artisan serve
```

Terminal 2, a interface:

```bash
cd C:\dev\projeto-tcc\frontend
npm run dev
```

Abra <http://localhost:5173> no navegador.

| E-mail | Senha |
|---|---|
| `administrador@polpadovale.com.br` | `senha123` |

O sistema opera com login único por enquanto. O controle de acesso por perfil
existe e funciona no servidor, mas a gestão de contas fica para quando houver
cadastro próprio, troca de senha e recuperação.

---

## Conferência final

Rode esta lista antes de considerar o ambiente pronto:

- [ ] `php -v` responde 8.3 ou superior
- [ ] `node -v` responde 20 ou superior
- [ ] O painel abre e mostra **6 lotes**
- [ ] O indicador 5 mostra **R$ 10.867,30**
- [ ] O formulário de lote lista entregas com saldo
- [ ] `php artisan test` passa 204 testes

Se o último item falhar por causa do banco de testes, não é problema para a
apresentação, mas vale criar o banco antes de mostrar os testes rodando.

---

## Quando alguma coisa não funciona

**A tela abre em branco ou dá erro de rede.** A API não está no ar. Confira
o terminal 1.

**Erro `could not find driver`.** As extensões `pdo_pgsql` e `pgsql` não
foram descomentadas no `php.ini`.

**Erro de autenticação no banco.** A senha no `.env` não bate com a definida
na instalação do PostgreSQL.

**`php` não é reconhecido.** A pasta do PHP não está no PATH, ou o terminal
foi aberto antes da alteração. Feche e abra o terminal de novo.

**O sistema fica lento.** Costuma ser disputa de disco com OneDrive, Steam ou
antivírus fazendo varredura. Feche o que estiver sincronizando.

---

## Atualizar o backup

Sempre que quiser congelar o estado atual do banco:

```bash
pg_dump -h 127.0.0.1 -U postgres -d agroindustria_tcc --clean --if-exists --no-owner --no-privileges -f backup\banco-apresentacao.sql
```
