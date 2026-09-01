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

**Ordem entre 403 e 422.** A autorização é verificada **antes** da validação:
quem não tem permissão recebe 403 mesmo enviando um payload inválido. Isso é
feito no `authorize()` do FormRequest, e não no controller — no controller a
validação rodaria primeiro, e um operador receberia 422 com a lista de campos
esperados antes de sequer ser barrado.

**Validade do token.** Definida por `SANCTUM_TOKEN_EXPIRATION` (padrão 720
minutos, um turno de 12 h). Um novo login não revoga os tokens anteriores: o
mesmo gestor pode estar no computador do escritório e no celular do galpão.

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

## Opções do domínio

### `GET /opcoes`

Listas controladas usadas pelos selects da interface: `unidades_medida`,
`tipos_custo` e `perfis`. Vêm da API, e não de constantes no front, para que
as duas camadas nunca discordem sobre quais valores são aceitos — a origem é
o mesmo enum PHP usado na validação.

```json
{ "data": { "unidades_medida": [ { "valor": "kg", "rotulo": "Quilograma (kg)" } ] } }
```

---

## Administração — perfil `admin`

### Usuários — `/usuarios`

| Método | Rota | Descrição |
|---|---|---|
| GET | `/usuarios` | lista, `?busca=&perfil=&ativo=` |
| POST | `/usuarios` | cria |
| GET | `/usuarios/{id}` | detalha |
| PUT | `/usuarios/{id}` | atualiza (senha opcional) |
| DELETE | `/usuarios/{id}` | **inativa**, não apaga |

Campos: `name`, `email` (único, normalizado para minúsculas), `password`
(mín. 8, com `password_confirmation`), `role`, `ativo`.

Na edição, `password` em branco significa **manter a senha atual** — quem só
troca o perfil de um colega não precisa redefinir a senha dele.

**`DELETE` inativa em vez de excluir.** Todo lote guarda quem o registrou;
apagar o usuário deixaria o histórico produtivo sem responsável, e a FK é
restritiva por isso. A inativação também **revoga os tokens** do usuário, então
sessões abertas caem na hora.

Três travas contra o administrador se trancar para fora:

| Situação | Resposta |
|---|---|
| Mudar o próprio perfil | 422 |
| Inativar a si mesmo (via `PUT` ou `DELETE`) | 422 / 403 |
| Rebaixar ou inativar o **último** administrador ativo | 422 |

Sem elas o sistema poderia ficar sem nenhum administrador — e ninguém mais
conseguiria criar usuários ou reativar alguém sem acesso direto ao banco.

### Auditoria — `GET /auditoria`

`?user_id=&acao=&entidade=&data_inicio=&data_fim=&page=`

Somente leitura. A tabela é **append-only**: a aplicação apenas insere, nunca
altera nem apaga — de outro modo o registro deixaria de servir como prova do
que aconteceu. Só `GET` existe; qualquer outro verbo devolve **405**.

Cada item traz `alteracoes`, com **apenas os campos que mudaram**:

```json
{
  "acao": "atualizou",
  "entidade": "Produto",
  "entidade_id": 1,
  "usuario": { "id": 1, "nome": "Ana Ribeiro", "email": "…" },
  "ip": "127.0.0.1",
  "registrado_em": "2026-08-31T14:50:00+00:00",
  "alteracoes": [
    { "campo": "nome", "de": "Polpa de Manga", "para": "Polpa de Manga Tommy" }
  ]
}
```

Listar todas as colunas de um lote editado esconderia o que de fato mudou no
meio de dezenas de campos iguais. `password` e `remember_token` nunca aparecem,
nem com hash.

A resposta inclui `opcoes.acoes` e `opcoes.entidades`, extraídas do próprio
banco: a lista de filtros acompanha o que o sistema realmente registrou, sem
uma constante para manter em dia.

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
| DELETE | `/produtos/{id}` | exclui; **422** se o produto ja tiver lotes |

```json
{ "nome": "Polpa de Manga", "unidade_medida": "kg", "descricao": "…", "ativo": true }
```

`nome` é único e `unidade_medida` só aceita valores de `GET /opcoes`.

### Matérias-primas — `/materias-primas`

Mesmos verbos. Campos: `nome`, `unidade_medida`,
`custo_unitario_referencia` (opcional, ≥ 0), `ativo`.

> `custo_unitario_referencia` só pré-preenche o formulário do lote. Não entra em
> nenhum cálculo: vale o `custo_unitario` registrado na linha do lote.

### Fornecedores — `/fornecedores`

Mesmos verbos. Campos: `nome` (único), `documento` (único quando informado),
`contato`. Não têm campo `ativo`. Documento em branco é gravado como `null`,
para que vários fornecedores possam ficar sem documento sem colidir na regra
de unicidade.

### Exclusão nos três cadastros

`DELETE` exclui de fato **apenas** quando o registro nunca foi usado. Se já
houver histórico, a resposta é **422** com a explicação e a contagem de usos:

```json
{
  "message": "Este produto já foi usado em 32 lote(s)…",
  "errors": { "produto": ["Este produto já foi usado em 32 lote(s) e não pode ser excluído. Inative-o para tirá-lo da lista de opções sem perder o histórico."] }
}
```

Inativar é uma ação distinta e reversível: `PUT` com `ativo: false`. O registro
some dos formulários de lote, mas continua sustentando a rastreabilidade
histórica. Fornecedores não têm `ativo`, então só podem ser excluídos enquanto
não estiverem vinculados a nenhuma entrega.

O `total_lotes` / `total_consumos` / `total_fornecimentos` devolvido em cada
recurso permite que a interface avise o usuário **antes** de ele tentar excluir.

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

Regras aplicadas pelo servidor. Tudo o que pode ser calculado **é** calculado
aqui — enviar esses campos no payload não tem efeito:

- `codigo_lote` é **gerado** (`{SIGLA}-{AAAAMMDD}-{NNN}`), nunca aceito do cliente.
- `unidade_medida` é herdada do produto.
- `user_id` vem do token, não do payload.
- `custo_total` de cada matéria-prima é **calculado** (`quantidade × custo_unitario`).
- Exatamente **uma** matéria-prima deve ter `principal: true`. Com uma única
  matéria-prima, o servidor a marca automaticamente.
- A mesma matéria-prima com o mesmo `lote_mp` não pode aparecer duas vezes no
  mesmo lote: dobraria o consumo registrado.
- `tipo` dos custos aceita apenas `mao_de_obra`, `indireto` e `outro`.
  O tipo `materia_prima` **não existe**: evita dupla contagem.
- Produto ou matéria-prima **inativos** são recusados na criação, mas continuam
  válidos ao editar um lote antigo — inativar não reescreve o histórico.

Tudo é gravado em **uma transação**: uma falha no meio não deixa lote sem
matéria-prima no banco.

**201** devolve o lote completo, já com os derivados.

### `GET /lotes/{id}`

Lote + matérias-primas + custos + dois blocos **derivados**, que não existem
como colunas no banco e são recalculados a cada consulta:

```json
{
  "custos_calculados": {
    "custo_materia_prima": "1877.85",
    "custo_por_tipo": { "mao_de_obra": "130.00", "indireto": "45.50", "outro": "0.00" },
    "custo_outros": "175.50",
    "custo_total": "2053.35",
    "custo_unitario": "5.5123"
  },
  "indicadores": {
    "quantidade_produzida": "372.5000",
    "materia_prima_principal": "600.0000",
    "consumo_materia_prima": "973.0000",
    "rendimento_pct": "62.08",
    "desperdicio_pct": "37.92"
  }
}
```

Note que `rendimento_pct` usa **apenas** a matéria-prima principal (372,5 / 600),
enquanto `consumo_materia_prima` é a soma bruta de todas as linhas (973). O
primeiro é uma razão e precisa de grandezas comparáveis; o segundo é um
somatório de consumo, onde misturar unidades não distorce nada.

`custo_unitario` tem 4 casas decimais: com 2, um insumo de R$ 0,0045 por
unidade viraria R$ 0,00.

Os dois blocos aparecem também em `GET /lotes` (a listagem faz eager loading
para não gerar N+1 ao derivar linha a linha).

### `PUT /lotes/{id}` — `admin`, `gestor`
Substitui as listas de matérias-primas e custos por completo. `codigo_lote` é imutável.

### `DELETE /lotes/{id}` — `admin`
Soft delete: o lote sai das consultas mas permanece no banco, preservando a
rastreabilidade histórica.

### `GET /lotes/proximo-codigo?produto_id=&data_fabricacao=`
Sugere o próximo código livre, para exibição no formulário.

---

## Módulo 2 — Rastreabilidade *(derivado, somente leitura)*

Não existe verbo de escrita neste módulo. A rastreabilidade já foi registrada
em `lote_materias_primas` no momento do lote; estas rotas apenas leem aquilo
de dois ângulos. Consulta liberada a **qualquer perfil**: recall não espera
aprovação.

O sistema não acompanha venda nem expedição (fora de escopo), então "jusante"
termina no lote de produção — é até onde a informação registrada alcança.

### `GET /rastreabilidade/lote/{codigo_lote}` — montante

Do produto acabado até a origem. Resolvido pelo **código do lote**, e não pelo
id: é o número impresso na embalagem, que o cliente informa ao reclamar.
Devolve **404** se o código não existir.

```json
{
  "data": {
    "lote": { "id": 12, "codigo_lote": "PMA-20260826-001", "produto": { "nome": "Polpa de Manga" }, "…": "…" },
    "origens": [
      {
        "materia_prima": { "id": 1, "nome": "Manga Tommy in natura", "unidade_medida": "kg" },
        "lote_mp": "MA-2026-2265",
        "procedencia": "Sitio Boa Esperanca - Barras/PI",
        "principal": true,
        "quantidade_utilizada": "269.2000",
        "fornecedor": { "id": 1, "nome": "Sitio Boa Esperanca", "documento": "…", "contato": "…" },
        "outros_lotes_afetados": 0
      }
    ],
    "resumo": {
      "total_materias_primas": 3,
      "fornecedores_envolvidos": 2,
      "outros_lotes_alcancados": 11
    }
  }
}
```

`outros_lotes_afetados` é o gancho do recall: partindo de um produto com
problema, mostra de imediato quantos outros lotes compartilham aquela origem.
Calculado em **uma consulta agrupada** para todas as linhas, não uma por linha.

### `GET /rastreabilidade/jusante?materia_prima_id=&lote_mp=` — jusante

De um lote de matéria-prima até **todos** os lotes de produção que o
consumiram. É a consulta de recall.

> O lote de origem vai por **query string**, e não no caminho da URL: números
> de lote reais frequentemente contêm barra (`123/2026`), que quebraria o
> casamento da rota. Isso corrige o desenho previsto na Etapa 1
> (`/rastreabilidade/materia-prima/{id}/lotes/{lote_mp}`).

```json
{
  "data": {
    "materia_prima": { "id": 6, "nome": "Embalagem plastica 1kg", "unidade_medida": "un" },
    "lote_mp": "EMB-202608",
    "fornecedores": [ { "id": 4, "nome": "Distribuidora Insumos Norte", "contato": "…" } ],
    "procedencias": ["Distribuidora Insumos Norte - Teresina/PI"],
    "resumo": {
      "lotes_afetados": 12,
      "quantidade_total_consumida": "4414.0000",
      "volume_total_produzido": "4408.5334"
    },
    "lotes": [
      { "id": 12, "codigo_lote": "PMA-20260826-001", "produto": { "nome": "Polpa de Manga" },
        "data_fabricacao": "2026-08-26", "data_validade": "2027-08-26",
        "quantidade_utilizada": "161.0000", "quantidade_produzida": "160.7124", "principal": false }
    ]
  }
}
```

`volume_total_produzido` responde à pergunta que importa no recall: quanto
produto acabado está envolvido.

### `GET /rastreabilidade/busca`

`?lote_mp=&procedencia=&fornecedor_id=&materia_prima_id=&data_inicio=&data_fim=`

Busca livre nas linhas de consumo, paginada. Serve para achar o ponto de
partida quando o gestor só tem um pedaço da informação — o número que veio na
nota, o nome da fazenda ou o fornecedor. Cada resultado traz o `lote` de
produção a que pertence, para saltar dali para qualquer um dos dois sentidos.

**Lotes excluídos** (soft delete) são ignorados nos três endpoints, inclusive
nas contagens.

---

## Módulo 3 — Gestão de Custos *(derivado, somente leitura)*

Não existe lançamento de custo. Os valores vêm de `lote_materias_primas` e
`lote_custos`, gravados junto com o lote — uma tela de "lançar custo" separada
quebraria a regra de entrada única. `POST /custos` devolve **405**.

### Duas naturezas de custo

| Campo | Natureza | Como se obtém |
|---|---|---|
| `custo_materia_prima` | **apurado** | `quantidade_utilizada × custo_unitario` — medição, sem rateio |
| `custo_outros` / `custo_por_tipo` | **atribuído** | informado pelo gestor ao registrar o lote |
| `custo_total` | soma | uma parcela medida + uma parcela atribuída |

Energia e água são apuradas em base mensal; imputá-las a um lote exige um
critério de rateio que o gestor escolhe. **A API não arbitra esse critério nem
calcula esses valores** — registra o que foi informado.

Por isso o contrato nunca chama o resultado de "custo real" ou "custo efetivo":
`custo_total` é o **custo do lote**, sem adjetivo que sugira medição integral.

`participacao_materia_prima_pct` expõe a proporção entre as duas naturezas, para
que a interface mostre quanto do número é medição e quanto é critério do gestor.

### `GET /custos/lote/{id}`

Composição do custo de um lote, com a origem de cada real: as linhas de
matéria-prima que somam o custo de insumo e os demais custos por tipo.

```json
{
  "data": {
    "lote": { "codigo_lote": "PMA-20260615-001", "quantidade_produzida": "372.5000", "…": "…" },
    "materias_primas": [
      { "nome": "Manga Tommy in natura", "lote_mp": "MA-2026-0345",
        "quantidade_utilizada": "600.0000", "custo_unitario": "2.8500", "custo_total": "1710.00" }
    ],
    "outros_custos": [
      { "tipo": "mao_de_obra", "tipo_rotulo": "Mão de obra", "descricao": "…", "valor": "130.00" }
    ],
    "custos_calculados": {
      "custo_materia_prima": "1877.85",
      "custo_por_tipo": { "mao_de_obra": "130.00", "indireto": "45.50", "outro": "0.00" },
      "custo_outros": "175.50",
      "custo_total": "2053.35",
      "custo_unitario": "5.5123"
    }
  }
}
```

### `GET /custos`

`?data_inicio=&data_fim=&produto_id=&page=&por_pagina=`

Comparativo do período. A resposta traz três blocos:

| Bloco | Abrangência |
|---|---|
| `data` | lotes da **página**, com custo total, unitário e `participacao_materia_prima_pct` |
| `resumo` | o **período inteiro** |
| `por_produto` | o **período inteiro**, agrupado por produto |

`resumo` e `por_produto` cobrem o período todo de propósito: somar apenas a
página exibida daria um total que muda conforme o gestor navega.

```json
{
  "data": [
    { "id": 12, "codigo_lote": "PMA-20260826-001", "produto": { "nome": "Polpa de Manga" },
      "quantidade_produzida": "160.7124", "custo_total": "940.61",
      "custo_unitario": "5.8528", "participacao_materia_prima_pct": "89.75" }
  ],
  "resumo": {
    "quantidade_lotes": 96,
    "volume_produzido": "32431.3288",
    "custo_materia_prima": "162927.63",
    "custo_por_tipo": { "mao_de_obra": "11747.75", "indireto": "5279.11", "outro": "3566.13" },
    "custo_outros": "20592.99",
    "custo_total": "183520.62",
    "custo_unitario_medio": "5.6587"
  },
  "por_produto": [
    { "produto": "Polpa de Acerola", "quantidade_lotes": 24, "volume_produzido": "6976.4561",
      "custo_total": "53239.66", "custo_unitario_medio": "7.6313" }
  ]
}
```

`custo_unitario_medio` é **ponderado pela produção**, não a média simples dos
custos unitários: um lote de 1000 kg não pode pesar o mesmo que um de 10 kg.
Há teste cobrindo exatamente essa diferença.

`participacao_materia_prima_pct` responde onde vale mexer para reduzir custo —
em polpa de fruta a matéria-prima costuma passar de 85% do total.

Com `data_fim` anterior a `data_inicio`, a resposta é **422**. Período sem
lotes devolve zeros e `custo_unitario_medio: null` — nunca divisão por zero.

---

## Módulo 4 — Painel Gerencial *(derivado, somente leitura)*

Todos aceitam `?data_inicio=&data_fim=&produto_id=&lote_id=`. O recorte usa a
mesma classe `FiltroDeLotes` do módulo de custos — há teste verificando que os
dois módulos devolvem o mesmo `custo_total` para o mesmo período.

`POST` em qualquer rota deste módulo devolve **405**: se o painel recebesse
lançamento, os indicadores deixariam de ser derivados do lote.

### `GET /indicadores` — os 6 cartões

```json
{
  "data": {
    "quantidade_lotes": 96,
    "volume_produzido": "32431.3288",
    "consumo_materia_prima": "85553.2309",
    "materia_prima_principal": "53044.8000",
    "rendimento_pct": "61.14",
    "desperdicio_pct": "38.86",
    "custo_total": "183520.62",
    "custo_unitario_medio": "5.6587",
    "unidade_medida": "kg",
    "unidades_distintas": 1
  }
}
```

`rendimento_pct` e `desperdicio_pct` vêm `null` quando não há matéria-prima
principal no recorte — a interface mostra "—" em vez de dividir por zero.

**`unidades_distintas`** conta as unidades de medida presentes no recorte.
Quando é maior que 1, o volume somado mistura grandezas (kg com litro) e perde
significado físico; `unidade_medida` vem `null` e a interface avisa. Filtrar
por um produto resolve.

### `GET /indicadores/series` — gráfico de linha

`&agrupar_por=dia|semana|mes` (padrão `mes`)

Cada ponto traz os mesmos indicadores do recorte, mais `periodo`
(`AAAA-MM-DD`, início do balde). Agrupado no banco com `date_trunc`.

### `GET /indicadores/comparativo` — gráfico de barras

`&agrupar_por=produto|lote|materia_prima` (padrão `produto`)

Cada item traz `id`, `rotulo` e os mesmos indicadores.

| Agrupamento | Observação |
|---|---|
| `produto` | todos os 6 indicadores |
| `lote` | todos os 6; limitado aos 30 de maior produção |
| `materia_prima` | só consumo e custo |

No agrupamento por matéria-prima, `volume_produzido`, `rendimento_pct` e
`custo_unitario_medio` vêm **`null`**, não zero: uma matéria-prima atravessa
vários lotes e não produz nada sozinha. Zero sugeriria rendimento nulo, que é
uma afirmação diferente de "não se aplica".

### `GET /relatorios/producao` e `GET /relatorios/custos`

`&formato=json|csv` (padrão `json`)

Em JSON, devolve `data` (lote a lote) e `resumo` do período. Em CSV, devolve um
arquivo pronto para abrir no Excel em português do Brasil:

- **BOM UTF-8** no início — sem ele o Excel lê os acentos como símbolos;
- separador **ponto e vírgula**, porque no locale pt-BR a vírgula já é o
  separador decimal;
- números com **vírgula decimal**, pelo mesmo motivo.

O nome do arquivo carrega o período: `relatorio-custos-20260801-a-20260831.csv`.

> A SPA baixa o CSV via Axios com `responseType: 'blob'`, e não por um `<a href>`
> direto: a API exige o token no cabeçalho `Authorization`, que um link comum
> não envia — o download voltaria 401.

---

## Situação da implementação

| Grupo | Situação |
|---|---|
| `/auth/*` | ✅ implementado (Etapa 1) |
| `/opcoes` | ✅ implementado (Etapa 2) |
| `/produtos`, `/materias-primas`, `/fornecedores` | ✅ implementado (Etapa 2) |
| `/usuarios`, `/auditoria` | ✅ implementado (Etapa 7) |
| `/lotes`, `/lotes/proximo-codigo` | ✅ implementado (Etapa 3) |
| `/rastreabilidade/*` | ✅ implementado (Etapa 4) |
| `/custos`, `/custos/lote/{id}` | ✅ implementado (Etapa 5) |
| `/indicadores/*`, `/relatorios/*` | ✅ implementado (Etapa 6) |
