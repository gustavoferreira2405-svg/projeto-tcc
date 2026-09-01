# Indicadores gerenciais

> **Regra de ouro:** nenhum indicador é digitado ou armazenado. Todos são
> calculados sob demanda a partir de `lotes` e `lote_materias_primas` pelo
> `IndicadorService` / `CustoService`.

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

## 5. Custo de matéria-prima

```
custo_mp = Σ lote_materias_primas.custo_total
```

onde cada linha é `quantidade_utilizada × custo_unitario`, com o preço vindo
do recebimento de onde a matéria-prima saiu.

### O que este indicador é

É o **custo direto de matéria-prima**, apurado por **medição**: a quantidade
foi observada no lote e o preço é o efetivamente pago naquela compra. Não há
rateio nem estimativa. Cada real é verificável na linha de consumo que o
originou.

### O que ele deliberadamente não é

Não é o custo de produção. Não inclui mão de obra, energia, água nem
depreciação, e o nome do indicador declara esse recorte.

Essas despesas são apuradas em **base mensal**. Imputá-las a um lote específico
exige um **critério de rateio** — por volume, por horas de máquina, por quilo
de insumo — e cada critério produz um número diferente. Nenhum deles é medição.

Registrá-las exigiria um **lançamento paralelo**: o gestor digitando, lote a
lote, valores que ele mesmo estimou. Isso é precisamente o que a regra de
entrada única dispensa.

> **Histórico da decisão.** Até a etapa 8 existia uma tabela `lote_custos` com
> mão de obra e indiretos digitados no formulário do lote, e a interface exibia
> um indicador de "% apurado" (`custo_mp ÷ custo_total`). Ambos foram removidos,
> por três razões:
>
> 1. **O percentual era auto-referente.** Comparava a parcela medida com o total
>    *lançado no sistema*, e não com o custo real da empresa — que o sistema não
>    conhece e, neste escopo, não conheceria.
> 2. **O incentivo era invertido.** Um lote sem mão de obra lançada exibia 100%
>    apurado: quanto pior o preenchimento, melhor o indicador parecia.
> 3. **Contradizia a regra de entrada única.** Consumo e produção são fatos que
>    o operador observa; rateio de energia é critério contábil.
>
> Ver a migration `2026_09_01_020000_remover_custos_atribuidos_do_lote`.

O gestor que precisar do custo cheio aplica, fora do sistema, o critério de
rateio que ele próprio conhece — partindo de um número de matéria-prima que
agora é confiável e auditável.

No agregado do período: `custo_mp_periodo = Σ custo_mp`.

## 6. Custo de matéria-prima por unidade

```
custo_unitario = custo_mp / quantidade_produzida
```

Quanto de matéria-prima, em reais, há em cada quilo (ou litro) de produto
acabado. É o número que permite comparar lotes de tamanhos diferentes e
produtos entre si.

No agregado do período usa-se a **média ponderada**:

```
custo_unitario_medio = Σ custo_mp / Σ quantidade_produzida
```

Média ponderada pela produção, e não média simples dos custos unitários — um
lote de 1000 kg não pode pesar o mesmo que um de 10 kg. Se `Σ P = 0`, retorna
`null`.

---

## Precisão numérica

Quantidades em `numeric(14,4)` e valores monetários em `numeric(14,2)` no
PostgreSQL. Os cálculos são feitos em SQL/PHP com `bcmath` onde o
arredondamento importa. Percentuais são devolvidos pela API com 2 casas.
