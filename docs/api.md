# Contrato da API REST

Base: `/api` · Formato: JSON · Autenticação: `Authorization: Bearer {token}` (Sanctum)

> **Observação de arquitetura:** o único verbo de escrita de dados operacionais
> é `POST /lotes`. Rastreabilidade, custos e indicadores são exclusivamente de
> leitura, porque derivam do lote. Essa assimetria é a expressão da regra de
> ouro no contrato da API.

## Convenções

| Situação | Status | Corpo |
|---|---|---|
| Sucesso com conteúdo | 200 | recurso ou `{ "data": … }` |
| Criação | 201 | recurso criado |
| Sucesso sem conteúdo | 204 | — |
| Erro de validação | 422 | `{ "message": …, "errors": { "campo": ["…"] } }` |
| Não autenticado | 401 | `{ "message": "Unauthenticated." }` |
| Sem permissão | 403 | `{ "message": "This action is unauthorized." }` |
| Não encontrado | 404 | `{ "message": "…" }` |

Listagens usam paginação padrão do Laravel (`data`, `links`, `meta`) com
`?page=` e `?por_pagina=` (padrão 15, máximo 100).

Datas: `AAAA-MM-DD`. Valores decimais são devolvidos como string para não
perder precisão em JavaScript.

---

## Autenticação

### `POST /auth/login` — público, limitado a 6 tentativas/minuto

```json
{ "email": "gestor@polpadovale.com.br", "password": "senha123" }
```

**200**
```json
{
  "token": "1|E5Ivdf…",
  "usuario": {
    "id": 2,
    "nome": "Carlos Menezes",
    "email": "gestor@polpadovale.com.br",
    "perfil": "gestor",
    "perfil_rotulo": "Gestor",
    "ativo": true,
    "permissoes": { "gerencia_cadastros": true, "gerencia_usuarios": false }
  }
}
```

**422** para credenciais inválidas ou usuário inativo. A mensagem é genérica de
propósito: não revela se o e-mail existe.

### `POST /auth/logout`
Revoga o token atual. **200** `{ "mensagem": "Sessao encerrada." }`

### `GET /auth/me`
Revalida o token guardado pela SPA. **200** `{ "data": { …usuário… } }`

---

## Usuários — perfil `admin`

| Método | Rota | Descrição |
|---|---|---|
| GET | `/usuarios` | lista, `?busca=&perfil=&ativo=` |
| POST | `/usuarios` | cria |
| GET | `/usuarios/{id}` | detalha |
| PUT | `/usuarios/{id}` | atualiza (senha opcional) |
| DELETE | `/usuarios/{id}` | inativa (não apaga: o histórico de lotes referencia o usuário) |

---

## Cadastros

Leitura: qualquer perfil autenticado. Escrita: `admin` e `gestor`.

### Produtos — `/produtos`

| Método | Rota | Filtros |
|---|---|---|
| GET | `/produtos` | `?busca=&ativo=&por_pagina=` |
| POST | `/produtos` | |
| GET | `/produtos/{id}` | |
| PUT | `/produtos/{id}` | |
| DELETE | `/produtos/{id}` | inativa; bloqueia com 422 se houver lotes |

```json
{ "nome": "Polpa de Manga", "unidade_medida": "kg", "descricao": "…", "ativo": true }
```

### Matérias-primas — `/materias-primas`

Mesmos verbos. Campos: `nome`, `unidade_medida`,
`custo_unitario_referencia` (opcional), `ativo`.

> `custo_unitario_referencia` só pré-preenche o formulário do lote. Não entra em
> nenhum cálculo: vale o `custo_unitario` registrado na linha do lote.

### Fornecedores — `/fornecedores`

Mesmos verbos. Campos: `nome`, `documento`, `contato`.

---

## Módulo 1 — Produção e Controle de Lotes ★ a entrada única

### `GET /lotes`

Filtros: `?data_inicio=&data_fim=&produto_id=&codigo_lote=&page=`

### `POST /lotes` — perfis `admin`, `gestor`, `operador`

Payload aninhado, persistido em **uma única transação**:

```json
{
  "produto_id": 1,
  "quantidade_produzida": 372.5,
  "data_fabricacao": "2026-08-28",
  "data_validade": "2027-08-28",
  "observacoes": null,
  "materias_primas": [
    {
      "materia_prima_id": 1,
      "fornecedor_id": 2,
      "lote_mp": "MA-2026-0345",
      "procedencia": "Fazenda Santa Rita - Barras/PI",
      "principal": true,
      "quantidade_utilizada": 600.0,
      "custo_unitario": 2.85
    }
  ],
  "custos": [
    { "tipo": "mao_de_obra", "descricao": "Equipe de processamento", "valor": 130.0 }
  ]
}
```

Regras aplicadas pelo servidor:

- `codigo_lote` é **gerado** (`{SIGLA}-{AAAAMMDD}-{NNN}`), nunca enviado pelo cliente.
- `unidade_medida` é herdada do produto.
- `user_id` vem do token, não do payload.
- `custo_total` de cada matéria-prima é **calculado** (`quantidade × custo_unitario`).
- Exatamente **uma** matéria-prima deve ter `principal: true`. Com uma única
  matéria-prima, o servidor a marca automaticamente.
- `tipo` dos custos aceita apenas `mao_de_obra`, `indireto` e `outro`.
  O tipo `materia_prima` **não existe**: evita dupla contagem.

**201** devolve o lote completo, já com custos e indicadores derivados.

### `GET /lotes/{id}`

Lote + matérias-primas + custos + valores derivados (custo total, custo
unitário, rendimento e desperdício do lote).

### `PUT /lotes/{id}` — `admin`, `gestor`
Substitui as listas de matérias-primas e custos por completo. `codigo_lote` é imutável.

### `DELETE /lotes/{id}` — `admin`
Soft delete: o lote sai das consultas mas permanece no banco, preservando a
rastreabilidade histórica.

### `GET /lotes/proximo-codigo?produto_id=&data_fabricacao=`
Sugere o próximo código livre, para exibição no formulário.

---

## Módulo 2 — Rastreabilidade *(derivado, somente leitura)*

### `GET /rastreabilidade/lote/{codigo_lote}` — montante

Do produto acabado até a origem: matérias-primas, lotes de MP, fornecedores e
procedência.

### `GET /rastreabilidade/materia-prima/{materia_prima_id}/lotes/{lote_mp}` — jusante

De um lote de matéria-prima até **todos** os lotes de produção que o
consumiram. É a consulta de recall.

### `GET /rastreabilidade/busca`

`?lote_mp=&procedencia=&fornecedor_id=&data_inicio=&data_fim=` — busca livre.

---

## Módulo 3 — Gestão de Custos *(derivado, somente leitura)*

### `GET /custos/lote/{id}`

```json
{
  "data": {
    "codigo_lote": "PMA-20260828-001",
    "quantidade_produzida": "372.5000",
    "custo_materia_prima": "1710.00",
    "custo_por_tipo": { "mao_de_obra": "130.00", "indireto": "45.00", "outro": "0.00" },
    "custo_total": "1885.00",
    "custo_unitario": "5.06"
  }
}
```

### `GET /custos`
`?data_inicio=&data_fim=&produto_id=` — comparativo entre lotes do período.

---

## Módulo 4 — Painel Gerencial *(derivado, somente leitura)*

Todos aceitam `?data_inicio=&data_fim=&produto_id=&lote_id=`.

### `GET /indicadores` — os 6 cartões

```json
{
  "data": {
    "volume_produzido": "10457.4000",
    "consumo_materia_prima": "17023.4000",
    "rendimento_pct": "61.43",
    "desperdicio_pct": "38.57",
    "custo_total": "48210.55",
    "custo_unitario_medio": "4.61",
    "quantidade_lotes": 32,
    "unidade_medida": "kg"
  }
}
```

`rendimento_pct` e `desperdicio_pct` vêm `null` quando não há matéria-prima
principal no recorte — a interface mostra "—" em vez de dividir por zero.

### `GET /indicadores/series` — gráfico de linha
`&agrupar_por=dia|semana|mes`

### `GET /indicadores/comparativo` — gráfico de barras
`&agrupar_por=produto|lote|materia_prima`

### `GET /relatorios/producao` e `GET /relatorios/custos`
`&formato=json|csv`

---

## Situação da implementação

| Grupo | Situação |
|---|---|
| `/auth/*` | ✅ implementado (Etapa 1) |
| `/usuarios`, `/produtos`, `/materias-primas`, `/fornecedores` | Etapa 2 |
| `/lotes` | Etapa 3 |
| `/rastreabilidade/*` | Etapa 4 |
| `/custos/*` | Etapa 5 |
| `/indicadores/*`, `/relatorios/*` | Etapa 6 |
