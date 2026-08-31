# Indicadores gerenciais

> **Regra de ouro:** nenhum indicador é digitado ou armazenado. Todos são
> calculados sob demanda a partir de `lotes`, `lote_materias_primas` e
> `lote_custos` pelo `IndicadorService` / `CustoService`.

São exatamente **6**. Indicadores fora desta lista (produtividade, margem de
lucro, giro de estoque, desempenho operacional) estão **fora de escopo**.

## Convenções

- `P` = `lotes.quantidade_produzida`
- `MP` = `lote_materias_primas.quantidade_utilizada`
- `MP_principal` = `MP` das linhas com `principal = true`
- Período = intervalo `[data_inicio, data_fim]` sobre `lotes.data_fabricacao`

---

## 1. Volume produzido

```
volume_produzido = Σ P   (dos lotes do período/filtro)
```
Unidade: a `unidade_medida` do lote. Origem: Produção e Controle de Lotes.

> ⚠️ **Recorte com unidades mistas.** Se o filtro reúne produtos medidos em
> unidades diferentes (kg e litro, por exemplo), essa soma deixa de ter
> significado físico. A API devolve `unidades_distintas`; quando é maior que 1,
> o painel avisa e sugere filtrar por um produto. O mesmo vale para o
> rendimento agregado.

## 2. Consumo de matéria-prima

```
consumo_mp = Σ MP   (de todas as MPs dos lotes do período/filtro)
```
Somatório bruto, agrupável por matéria-prima na tela de detalhe.

## 3. Rendimento (%)

```
rendimento_pct = ( Σ P / Σ MP_principal ) × 100
```

**Decisão de modelagem (validada):** a base é a **matéria-prima principal**,
marcada pelo campo booleano `lote_materias_primas.principal`.

*Justificativa:* um lote de polpa pode consumir 100 kg de manga + 2 kg de
açúcar + 50 L de água. Somar quantidades de unidades diferentes produziria um
número sem significado físico. A agroindústria mede rendimento como
"quantos kg de polpa saem de 100 kg de manga" — ou seja, contra a MP principal.

Regras:
- Cada lote deve ter **exatamente uma** MP marcada como principal (validado no
  `StoreLoteRequest`); se houver só uma MP, ela é a principal automaticamente.
- Se `Σ MP_principal = 0`, o indicador retorna `null` (exibido como "—"), nunca
  divisão por zero.
- Rendimento acima de 100% é possível (ex.: adição de água) e não é erro; a UI
  apenas sinaliza visualmente.

## 4. Desperdício (%)

```
desperdicio_pct = ( ( Σ MP_principal − Σ P ) / Σ MP_principal ) × 100
```

Equivale a `100 − rendimento_pct`. Mesma base e mesmas regras de nulo do
indicador 3. Mantido como indicador próprio por estar na especificação e por
ser a leitura que o gestor procura.

## 5. Custo por lote

```
custo_mp    = Σ lote_materias_primas.custo_total
custo_outros = Σ lote_custos.valor
custo_lote  = custo_mp + custo_outros
```

Onde `lote_materias_primas.custo_total = quantidade_utilizada × custo_unitario`,
calculado no backend — **nunca digitado**.

**Decisão de modelagem (validada):** o tipo `materia_prima` foi **removido** do
enum de `lote_custos`. Tipos aceitos: `mao_de_obra`, `indireto`, `outro`.

*Justificativa:* o custo de matéria-prima já entra integralmente por
`lote_materias_primas`. Manter o tipo abriria caminho para dupla contagem no
somatório acima.

No agregado do período: `custo_total_periodo = Σ custo_lote`.

## 6. Custo unitário

```
custo_unitario = custo_lote / quantidade_produzida
```

No agregado do período usa-se o **custo unitário médio ponderado**:

```
custo_unitario_medio = Σ custo_lote / Σ quantidade_produzida
```

Média ponderada pela produção, e não média simples dos custos unitários — um
lote de 1000 kg não pode pesar o mesmo que um de 10 kg. Se `Σ P = 0`, retorna
`null`.

---

## Precisão numérica

Quantidades em `numeric(14,4)` e valores monetários em `numeric(14,2)` no
PostgreSQL. Os cálculos são feitos em SQL/PHP com `bcmath` onde o
arredondamento importa. Percentuais são devolvidos pela API com 2 casas.
