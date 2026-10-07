---
name: Gestão da Produção
description: Produção, rastreabilidade e custo de matéria-prima para agroindústria pequena, a partir de três registros.
colors:
  casco-verde: "#123f24"
  acao-verde: "#1f6b3b"
  foco-verde: "#2e8b4f"
  verde-borda-forte: "#a9d6bb"
  verde-borda: "#c4e2d0"
  selecao-verde: "#e4f0e8"
  tinta: "#161a18"
  tinta-media: "#3d4440"
  tinta-apagada: "#5b625e"
  linha-forte: "#d2d6d3"
  linha: "#dcdfdc"
  linha-fraca: "#eceeed"
  fundo: "#f3f4f2"
  superficie: "#ffffff"
  casco-texto: "#d9e6dd"
  casco-apagado: "#a9c2b1"
  atencao-fundo: "#fdf1df"
  atencao-borda: "#efc88f"
  atencao-texto: "#7a3c06"
  erro: "#b42318"
  erro-escuro: "#8f1c13"
  erro-fundo: "#fdecea"
  erro-borda: "#f2b8b1"
  erro-texto: "#7a1d14"
  info-fundo: "#e8eef8"
  info-borda: "#bccde9"
  info-texto: "#183f7a"
typography:
  titulo:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 700
    lineHeight: 1.2
    letterSpacing: "-0.02em"
  destaque:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 700
    lineHeight: 1.1
    letterSpacing: "-0.02em"
    fontFeature: "tnum"
  secao:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 650
    lineHeight: 1.2
  corpo:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  tabela:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 400
    fontVariation: "'wdth' 88"
    fontFeature: "tnum"
  rotulo:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
  etiqueta:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontWeight: 700
    fontVariation: "'wdth' 88"
    fontFeature: "tnum"
rounded:
  etiqueta: "3px"
  sm: "4px"
  md: "6px"
spacing:
  "1": "4px"
  "2": "8px"
  "3": "12px"
  "4": "16px"
  "5": "24px"
  "6": "32px"
  "7": "48px"
components:
  botao-primario:
    backgroundColor: "{colors.acao-verde}"
    textColor: "{colors.superficie}"
    rounded: "{rounded.sm}"
    height: "44px"
    padding: "0 18px"
  botao-primario-hover:
    backgroundColor: "{colors.casco-verde}"
  botao-secundario:
    backgroundColor: "{colors.superficie}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.sm}"
    height: "44px"
  campo:
    backgroundColor: "{colors.superficie}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.sm}"
    height: "44px"
    padding: "0 12px"
  superficie:
    backgroundColor: "{colors.superficie}"
    rounded: "{rounded.md}"
    padding: "24px"
  etiqueta-lote:
    backgroundColor: "{colors.superficie}"
    textColor: "{colors.tinta}"
    typography: "{typography.etiqueta}"
    rounded: "{rounded.etiqueta}"
  selo-atencao:
    backgroundColor: "{colors.atencao-fundo}"
    textColor: "{colors.atencao-texto}"
    rounded: "{rounded.etiqueta}"
  menu-item-ativo:
    backgroundColor: "{colors.superficie}"
    textColor: "{colors.casco-verde}"
    rounded: "{rounded.sm}"
    height: "44px"
---

# Design System: Gestão da Produção

Fonte da verdade dos valores: `frontend/src/assets/base.css` (tokens em `:root`). Este arquivo descreve como usá-los. Os títulos das seções seguem o formato DESIGN.md; o conteúdo, como o resto do projeto, é em português. Histórico das decisões e medições: `docs/polimento-ui.md`.

## Overview

**Estrela-guia: "A etiqueta do lote"**

Cada lote é uma etiqueta que prova de onde veio. O código do lote é o objeto central da interface e aparece sempre do mesmo jeito, como etiqueta impressa, em tabelas, alertas, rastreabilidade e detalhe. Cada tela é a ficha que acompanha essa etiqueta: fundo claro neutro, superfícies brancas separadas por linha fina, cantos quase retos, nenhuma sombra no que está parado. O verde-escuro é o casco da interface, o menu lateral inteiro; o verde médio é a ação principal e a seleção; a tinta é escura e neutra; âmbar e vermelho aparecem só para estado.

É uma ferramenta de operação, não uma vitrine: quem usa tem pouca prática com computador e alterna entre o escritório e o celular na produção. Densidade moderada, uma família tipográfica, números alinhados em coluna, texto que diz o que fazer. A identidade vem de um movimento só (a etiqueta e a cadeia de origem, produção e destino), e o resto fica quieto.

Recusas confirmadas pelo autor: o visual de painel administrativo genérico (cartões brancos iguais com sombra suave, três indicadores de número grande, verde em todas as superfícies, gradiente) e o painel escuro de "sala de controle".

**Características:**
- Código do lote sempre em etiqueta (`EtiquetaLote.vue`), clicável para a ficha.
- Números lado a lado numa régua com linhas finas, nunca em cartões de indicador.
- Uma frase útil no topo de cada tela; a explicação longa fica em "Como funciona".
- Tema claro apenas, por decisão de produto (luz fria de escritório e de fábrica).

## Colors

Verde da marca contido em três papéis, neutros sem tingimento verde e cores de estado separadas da marca.

### Primary
- **Verde casco** (#123f24): fundo do menu lateral inteiro e do painel de marca no login; hover do botão principal.
- **Verde ação** (#1f6b3b): botão principal, links, aba ativa sublinhada, linha do gráfico, borda de campo em foco.
- **Verde foco** (#2e8b4f): contorno de foco (3 px) e marcadores de sucesso.
- **Verde seleção** (#e4f0e8): seleção de texto, fundo de hover de links e botões de texto, selo neutro de marca.

### Neutral
- **Tinta** (#161a18): texto principal e números da régua.
- **Tinta média** (#3d4440): texto de apoio com peso, rótulos da régua.
- **Tinta apagada** (#5b625e): texto secundário, cabeçalhos de tabela, notas.
- **Linha** (#dcdfdc) e **linha forte** (#d2d6d3): bordas de superfície, divisões da régua, bordas de campo.
- **Linha fraca** (#eceeed): divisões entre linhas de tabela.
- **Fundo** (#f3f4f2) e **superfície** (#ffffff): página e superfícies de trabalho.

### Estado (não conta como acento)
- **Atenção** (fundo #fdf1df, borda #efc88f, texto #7a3c06): "Precisa de atenção", selos de validade, clientes a avisar.
- **Erro** (#b42318; fundo #fdecea, borda #f2b8b1, texto #7a1d14): mensagens de erro, ação de excluir, selo "descartar".
- **Informação** (fundo #e8eef8, borda #bccde9, texto #183f7a): avisos informativos, selo "repor".

### Named Rules
**A regra dos três papéis do verde.** O verde é casco, ação ou seleção. Não colore números, títulos, cartões nem gráficos de mais de uma série.

**A regra do estado com forma.** Estado nunca depende só de cor: o selo tem texto ("vencido", "vence em 8 dias"), a aba ativa tem borda ou sublinhado, o item de menu ativo tem fundo branco e negrito.

## Typography

**Fonte única:** Archivo, variável de 400 a 700 e de 75% a 100% de largura, servida do próprio projeto (`frontend/public/fonts/archivo-latin.woff2`, licença OFL ao lado), com reserva Segoe UI e system-ui.

**Caráter:** uma grotesca de origem industrial, firme e legível em tamanho pequeno. A largura estreita (88%) dá às tabelas e à etiqueta o aspecto de impressão térmica sem trocar de família.

### Hierarchy
- **Destaque** (700, 36 px, 1,1): números principais da régua.
- **Título** (700, 28 px, 1,2, -0,02em): o `h1` de cada tela.
- **Grande** (24 px): números secundários de destaque e etiqueta grande da ficha.
- **Seção** (650, 20 px, 1,2): `h2`.
- **Subtítulo** (18 px): `h3` e marcos da cadeia.
- **Corpo** (400, 16 px, 1,5): texto corrido, até 68ch.
- **Compacto** (15 px): texto de tabela e textos secundários.
- **Rótulo** (600, 14 px): rótulos de campo e da régua, botões de texto.
- **Meta** (13 px) e **mini** (12 px): cabeçalhos de tabela, notas e selos. Nada abaixo de 12 px.

### Named Rules
**A regra da escala fechada.** Só os dez tamanhos acima (`--tipo-mini` a `--tipo-destaque`). Nenhum `font-size` solto.

**A regra do número em coluna.** Todo número usa `tabular-nums` e não quebra linha (`.numero`); toda quantidade aparece com a unidade.

## Layout

Casco fixo à esquerda (menu verde de 252 px) e área de trabalho clara; no celular o menu vira gaveta e a marca fica num bloco verde no canto. Cada tela abre com título, uma frase e "Como funciona", seguidos da ação principal à direita (embaixo, em largura total, no celular). Filtros ficam numa barra fora das superfícies. Espaçamento em degraus de 4 px (`--espaco-1` a `--espaco-7`); seções separadas por 24 px. Tabelas viram cartões empilhados com rótulo por campo abaixo de 720 px; grades de formulário viram uma coluna abaixo de 700 px. Nenhuma rolagem lateral em 390 px.

## Elevation & Depth

Plano por padrão. Superfícies se separam por linha fina de 1 px, não por sombra. A única sombra (`--sombra-md`) é de quem flutua sobre a página: menu Exportar, janelas, avisos e o link "Pular para o conteúdo" quando recebe foco.

### Shadow Vocabulary
- **Flutuante** (`box-shadow: 0 8px 24px rgba(22, 26, 24, 0.14), 0 1px 3px rgba(22, 26, 24, 0.08)`): só para elementos sobrepostos.
- **Véu** (`rgba(22, 26, 24, 0.5)`): fundo atrás das janelas.

### Named Rules
**A regra do plano.** Nada que está parado na página tem sombra.

## Shapes

Cantos de etiqueta: 3 px na etiqueta do lote e nos selos, 4 px em botões, campos e alertas da página, 6 px nas superfícies, na régua e nos avisos flutuantes. Pílulas não são usadas; círculos só no furo da etiqueta, nos marcos da cadeia e no avatar. Bordas de 1 px; a etiqueta do lote de produção tem traço de 1,5 px (2 px na versão grande).

## Components

### Etiqueta do lote (`components/ui/EtiquetaLote.vue`)
A assinatura da interface. Borda de etiqueta, furo à esquerda, Archivo estreita em negrito, números alinhados e sem quebra. Duas variantes: lote de produção (traço forte em tinta, link para a ficha, hover verde) e lote do fornecedor (`origem`, traço leve em tinta apagada, sem link). Versão `grande` como título da ficha.

### Régua de números (`.regua` em `base.css`)
Uma superfície com números lado a lado separados por linhas finas; segunda linha para os secundários; rodapé com o botão "Como cada número é calculado". Empilha abaixo de 860 px. Substitui qualquer cartão de indicador.

### Cadeia (`.cadeia`, `.marco` em `base.css`)
Lista ordenada vertical com três marcos (origem, produção, destino), cada um com círculo verde sobre uma linha contínua na margem. Usada nas três consultas de rastreabilidade.

### Buttons
- **Shape:** 4 px, altura mínima de 44 px.
- **Principal:** verde ação com texto branco; hover em verde casco.
- **Secundário:** branco, borda linha forte, texto tinta; hover em linha fraca.
- **Perigo:** vermelho de erro; hover em erro escuro.
- **Botão de texto** (`.botao-link`): verde ação, 600, 36 px (44 px no celular), fundo verde seleção no hover.
- **Foco:** contorno de 3 px em verde foco, afastado 2 px; branco dentro do menu.

### Chips (`.etiqueta` em `base.css`)
- **Estilo:** 12 px, 700, canto de 3 px, sem quebra. Padrão verde seleção com borda verde; `--alerta` em cores de atenção; `--aviso` em cinza.
- **Texto:** sempre por extenso ("vence em 8 dias", "vencido", "inativo"), nunca abreviado.

### Cards / Containers
- **Corner Style:** 6 px.
- **Background:** superfície branca sobre o fundo.
- **Shadow Strategy:** nenhuma (ver Elevation).
- **Border:** 1 px linha.
- **Internal Padding:** 24 px. Nunca uma superfície dentro de outra.

### Inputs / Fields
- **Style:** branco, borda de 1 px linha forte, 4 px, altura de 44 px, rótulo acima em 14 px 600, ajuda abaixo em 13 px.
- **Focus:** borda verde ação mais o contorno de foco.
- **Error:** borda vermelha, `aria-invalid`, mensagem abaixo e foco levado ao primeiro campo com problema.

### Navigation
Menu lateral verde casco, itens de 44 px com ícone e texto em `#d9e6dd`; hover com branco translúcido; item atual em fundo branco, texto verde casco e negrito. Grupos "Cadastros" e "Conta" com rótulo em `#a9c2b1`, sem caixa alta.

### Estados (`EstadoCarregando.vue`, `TabelaCadastro.vue`)
Carregamento como esqueleto na forma do conteúdo, com frase visível do que está carregando, só depois de 150 ms. Lista que atualiza fica esmaecida em vez de sumir. Vazio sempre com próximo passo (limpar filtros ou o primeiro registro). Erro sempre com "Tentar de novo".

### Ajuda (`ComoFunciona.vue`) e volta (`LinkVoltar.vue`)
"Como funciona" é um botão recolhível com seta em SVG e `aria-expanded`, fechado por padrão. O link de voltar tem seta em SVG escondida do leitor de tela e alvo de 32 px (44 px no celular).

## Do's and Don'ts

### Do:
- **Do** mostrar todo código de lote com `EtiquetaLote`, em qualquer tela.
- **Do** usar os tokens de `base.css` para cor, tipo, espaço e canto; cor nova entra como token antes de ser usada.
- **Do** abrir cada tela com uma frase que diga a tarefa, e guardar a explicação do sistema em "Como funciona".
- **Do** escrever selos e rótulos por extenso, com singular e plural conforme o número (`plural()` e `formatarPrazo()`).
- **Do** dar a todo alvo de toque pelo menos 24 px no computador e 44 px no celular.
- **Do** desenhar ícones em SVG com `aria-hidden="true"`.

### Don't:
- **Don't** usar cartões de indicador com número grande; números vão na régua.
- **Don't** pôr sombra em superfície parada, gradiente, faixa lateral colorida ou texto em caixa alta acima de títulos.
- **Don't** usar glifos de texto como ícone ("←", "✓", "×", "+").
- **Don't** colorir com verde o que não é casco, ação ou seleção; nem usar âmbar ou vermelho fora de estado.
- **Don't** usar pílulas; o canto da interface é de etiqueta.
- **Don't** escrever na tela como o sistema é construído ("registro operacional", "derivado"); escreva o que a pessoa faz.
