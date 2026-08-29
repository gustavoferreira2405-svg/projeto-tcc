# Modelo de dados

O **lote de produção** é a entidade central: é o único ponto de entrada de
dados operacionais e a origem de toda a rastreabilidade, dos custos e dos
indicadores.

## Diagrama entidade-relacionamento

```mermaid
erDiagram
    USERS ||--o{ LOTES : "registra"
    PRODUTOS ||--o{ LOTES : "e produzido em"
    LOTES ||--|{ LOTE_MATERIAS_PRIMAS : "consome"
    LOTES ||--o{ LOTE_CUSTOS : "acumula"
    MATERIAS_PRIMAS ||--o{ LOTE_MATERIAS_PRIMAS : "e consumida em"
    FORNECEDORES ||--o{ LOTE_MATERIAS_PRIMAS : "fornece"
    USERS ||--o{ AUDIT_LOGS : "gera"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin|gestor|operador"
    }
    PRODUTOS {
        bigint id PK
        string nome
        string unidade_medida
        text descricao
        boolean ativo
    }
    MATERIAS_PRIMAS {
        bigint id PK
        string nome
        string unidade_medida
        numeric custo_unitario_referencia
        boolean ativo
    }
    FORNECEDORES {
        bigint id PK
        string nome
        string documento
        string contato
    }
    LOTES {
        bigint id PK
        string codigo_lote UK
        bigint produto_id FK
        numeric quantidade_produzida
        string unidade_medida
        date data_fabricacao
        date data_validade
        text observacoes
        bigint user_id FK
    }
    LOTE_MATERIAS_PRIMAS {
        bigint id PK
        bigint lote_id FK
        bigint materia_prima_id FK
        bigint fornecedor_id FK
        string lote_mp
        string procedencia
        boolean principal
        numeric quantidade_utilizada
        numeric custo_unitario
        numeric custo_total
    }
    LOTE_CUSTOS {
        bigint id PK
        bigint lote_id FK
        enum tipo "mao_de_obra|indireto|outro"
        string descricao
        numeric valor
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string acao
        string entidade
        bigint entidade_id
        jsonb dados_anteriores
        jsonb dados_novos
        string ip
    }
```

## Dicionário de dados

### `users`
| Coluna | Tipo | Regras |
|---|---|---|
| id | bigserial PK | |
| name | varchar(255) | obrigatório |
| email | varchar(255) | único, obrigatório |
| password | varchar(255) | hash bcrypt, nunca em texto puro |
| role | varchar(20) | `admin` \| `gestor` \| `operador`, default `operador` |
| timestamps | | |

**Perfis:** `admin` = tudo, incluindo usuários e exclusão de lotes.
`gestor` = cadastros + lotes + todas as consultas. `operador` = registra lotes
e consulta; não altera cadastros nem acessa usuários.

### `produtos`
| Coluna | Tipo | Regras |
|---|---|---|
| id | bigserial PK | |
| nome | varchar(150) | obrigatório |
| unidade_medida | varchar(10) | lista controlada: kg, g, t, L, mL, un, cx, sc, dz |
| descricao | text | opcional |
| ativo | boolean | default `true` |

Produto inativo não aparece no formulário de lote, mas continua nos lotes
históricos (nunca é apagado — a rastreabilidade depende dele).

### `materias_primas`
| Coluna | Tipo | Regras |
|---|---|---|
| id | bigserial PK | |
| nome | varchar(150) | obrigatório |
| unidade_medida | varchar(10) | |
| custo_unitario_referencia | numeric(14,4) | opcional, só pré-preenche o formulário |
| ativo | boolean | default `true` |

`custo_unitario_referencia` **não** é usado nos cálculos: o custo que vale é o
`custo_unitario` registrado na linha do lote (preço real daquela compra).

### `fornecedores`
| Coluna | Tipo | Regras |
|---|---|---|
| id | bigserial PK | |
| nome | varchar(150) | obrigatório |
| documento | varchar(20) | CNPJ/CPF, opcional |
| contato | varchar(150) | telefone/e-mail, opcional |

### `lotes` — entidade central
| Coluna | Tipo | Regras |
|---|---|---|
| id | bigserial PK | |
| codigo_lote | varchar(30) | **único**, gerado pelo sistema |
| produto_id | bigint FK → produtos | restrict |
| quantidade_produzida | numeric(14,4) | > 0 |
| unidade_medida | varchar(10) | herdada do produto |
| data_fabricacao | date | obrigatória, não futura |
| data_validade | date | opcional, ≥ data_fabricacao |
| observacoes | text | opcional |
| user_id | bigint FK → users | restrict, quem registrou |
| deleted_at | timestamp | soft delete |

**Índices:** `codigo_lote` (unique), `data_fabricacao`, `produto_id`.

**Formato do código:** `{SIGLA_PRODUTO}-{AAAAMMDD}-{NNN}` — ex.: `POL-20260828-001`.
Sequencial diário por produto, gerado no `CodigoLoteService` dentro da mesma
transação do lote.

### `lote_materias_primas` — consumo + rastreabilidade + custo de MP
| Coluna | Tipo | Regras |
|---|---|---|
| id | bigserial PK | |
| lote_id | bigint FK → lotes | **cascade** |
| materia_prima_id | bigint FK → materias_primas | restrict |
| fornecedor_id | bigint FK → fornecedores | nullable, restrict |
| lote_mp | varchar(60) | nº do lote da matéria-prima |
| procedencia | varchar(200) | origem (fazenda, região, nota fiscal) |
| principal | boolean | default `false`, base do rendimento |
| quantidade_utilizada | numeric(14,4) | > 0 |
| custo_unitario | numeric(14,4) | ≥ 0 |
| custo_total | numeric(14,2) | **calculado**: qtd × custo_unitario |

**Índices:** `lote_id`, `materia_prima_id`, `lote_mp`,
`(materia_prima_id, lote_mp)` — este último sustenta a rastreabilidade a jusante.

Esta é a tabela que faz a ponte entre os três módulos derivados: ela carrega ao
mesmo tempo o *consumo* (indicadores), a *origem* (rastreabilidade) e o
*custo de MP* (gestão de custos), tudo a partir de um único registro.

### `lote_custos` — demais custos do lote
| Coluna | Tipo | Regras |
|---|---|---|
| id | bigserial PK | |
| lote_id | bigint FK → lotes | **cascade** |
| tipo | varchar(20) | `mao_de_obra` \| `indireto` \| `outro` |
| descricao | varchar(200) | obrigatória |
| valor | numeric(14,2) | ≥ 0 |

> ⚠️ O tipo `materia_prima` foi **removido** do enum original para eliminar
> dupla contagem — ver `docs/indicadores.md`, indicador 5.

### `audit_logs` — RNF de segurança
| Coluna | Tipo |
|---|---|
| id | bigserial PK |
| user_id | bigint FK → users, nullable |
| acao | varchar(20) — criou/atualizou/excluiu/login/logout |
| entidade | varchar(60) |
| entidade_id | bigint nullable |
| dados_anteriores | jsonb nullable |
| dados_novos | jsonb nullable |
| ip | varchar(45) |
| created_at | timestamp |

Registra as operações sensíveis exigidas pelo RNF de segurança. É append-only:
não tem update nem delete pela aplicação.

### `personal_access_tokens`
Tabela padrão do Laravel Sanctum, para os tokens da SPA.

## O que NÃO existe (por decisão de escopo)

Não há tabela de estoque, saldo, movimentação, preço de venda, etiqueta/QR
Code, horas-homem ou capacidade instalada. O consumo de matéria-prima é
**derivado** de `lote_materias_primas`, não controlado.

Também **não existe** tabela de indicadores: eles são calculados em tempo de
consulta.
