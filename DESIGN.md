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
  borda-campo: "#858c88"
  linha-forte: "#d2d6d3"
  linha: "#dcdfdc"
  linha-fraca: "#eceeed"
  fundo-cinza: "#f3f4f2"
  folha: "#ffffff"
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
    fontSize: "2rem"
    fontWeight: 760
    lineHeight: 1.08
    letterSpacing: "-0.015em"
    fontVariation: "'wdth' 118"
  destaque:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 760
    lineHeight: 1.1
    letterSpacing: "-0.015em"
    fontVariation: "'wdth' 118"
    fontFeature: "tnum"
  secao:
    fontFamily: "Archivo, Segoe UI, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 720
    lineHeight: 1.2
    fontVariation: "'wdth' 118"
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
    textColor: "{colors.folha}"
    rounded: "{rounded.sm}"
    height: "44px"
    padding: "0 18px"
  botao-primario-hover:
    backgroundColor: "{colors.casco-verde}"
  botao-secundario:
    backgroundColor: "{colors.folha}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.sm}"
    height: "44px"
  botao-lancar:
    backgroundColor: "{colors.folha}"
    textColor: "{colors.casco-verde}"
    rounded: "{rounded.sm}"
    height: "44px"
  campo:
    backgroundColor: "{colors.folha}"
    textColor: "{colors.tinta}"
    borderColor: "{colors.borda-campo}"
    rounded: "{rounded.sm}"
    height: "44px"
    padding: "0 12px"
  secao:
    backgroundColor: "{colors.folha}"
    borderTop: "2px solid {colors.tinta}"
    padding: "16px 0 0"
  etiqueta-lote:
    backgroundColor: "{colors.folha}"
    textColor: "{colors.tinta}"
    typography: "{typography.etiqueta}"
    rounded: "{rounded.etiqueta}"
  selo-atencao:
    backgroundColor: "{colors.atencao-fundo}"
    textColor: "{colors.atencao-texto}"
    rounded: "{rounded.etiqueta}"
  quadro-atencao:
    backgroundColor: "{colors.atencao-fundo}"
    textColor: "{colors.tinta}"
    borderColor: "{colors.atencao-borda}"
    rounded: "{rounded.md}"
    padding: "24px"
  aviso-em-linha:
    backgroundColor: "{colors.atencao-fundo}"
    textColor: "{colors.atencao-texto}"
    borderColor: "{colors.atencao-borda}"
    rounded: "{rounded.sm}"
    padding: "14px 16px"
  selo-erro:
    backgroundColor: "{colors.erro-fundo}"
    textColor: "{colors.erro-texto}"
    rounded: "{rounded.etiqueta}"
  menu-item-ativo:
    backgroundColor: "{colors.folha}"
    textColor: "{colors.casco-verde}"
    rounded: "{rounded.sm}"
    height: "40px"
---

# Design System: Gestão da Produção

Fonte da verdade dos valores: `frontend/src/assets/base.css` (tokens em `:root`). Este arquivo descreve como usá-los. Os títulos das seções seguem o formato DESIGN.md; o conteúdo, como o resto do projeto, é em português. Histórico das decisões: `docs/polimento-ui.md` (outubro, primeira rodada) e `docs/redesign/` (redesign de 15/10/2026, com diagnóstico, direções e capturas de antes e depois).

## Overview

**Estrela-guia: "A etiqueta do lote", na direção "Ficha de produção"**

Cada lote é uma etiqueta que prova de onde veio, e cada tela é a ficha de controle que acompanha essa etiqueta. A área de trabalho é uma folha branca única, sem caixas empilhadas: as seções se separam por um traço de tinta de 2 px com o título logo abaixo, como num caderno de produção. O código do lote aparece sempre do mesmo jeito, como etiqueta impressa. O verde-escuro é o casco da interface (menu lateral inteiro); o verde médio é a ação principal e a seleção; a tinta é escura e neutra; âmbar e vermelho aparecem só para estado.

A identidade vem da tipografia. A mesma Archivo aparece em três larguras: larga (118%) nos títulos e números grandes, como a impressão das caixas de papelão; normal no texto; estreita (88%) nas tabelas e na etiqueta, como a impressora térmica.

É uma ferramenta de operação, não uma vitrine: quem usa tem pouca prática com computador e alterna entre o escritório e o celular na produção. Densidade moderada, uma família tipográfica, números alinhados em coluna, texto que diz o que fazer.

Recusas confirmadas pelo autor: o visual de painel administrativo genérico (cartões brancos iguais com sombra suave, três indicadores de número grande, verde em todas as superfícies, gradiente), o painel escuro de "sala de controle" e a direção "Linha de processo" (cores por etapa, menu no topo e fontes novas), avaliada em 15/10/2026.

**Características:**
- Folha única com seções sobre traço de tinta; nenhuma superfície dentro de outra.
- Títulos em Archivo larga; tabelas e etiqueta em Archivo estreita.
- Código do lote sempre em etiqueta (`EtiquetaLote.vue`), clicável para a ficha.
- Botão Lançar no menu e na barra do celular, com os três registros em ordem.
- Números lado a lado numa régua com linhas finas, nunca em cartões de indicador.
- Uma frase útil no topo de cada tela; a explicação longa fica em "Como funciona".
- Tema claro apenas, por decisão de produto (luz fria de escritório e de fábrica).

## Colors

Verde da marca contido em três papéis, neutros sem tingimento verde e cores de estado separadas da marca.

### Primary
- **Verde casco** (#123f24): fundo do menu lateral inteiro e do painel de marca no login; hover do botão principal; marca do item atual na barra do celular.
- **Verde ação** (#1f6b3b): botão principal, links, aba ativa sublinhada, linha do gráfico, borda de campo em foco, ícone do Lançar no celular, contagem de filtros ligados.
- **Verde foco** (#2e8b4f): contorno de foco (3 px) e marcadores de sucesso.
- **Verde seleção** (#e4f0e8): seleção de texto, fundo de hover de links, botões de texto e itens de menu, selo neutro de marca.

### Neutral
- **Tinta** (#161a18): texto principal, números da régua e o traço de 2 px que abre cada seção.
- **Tinta média** (#3d4440): texto de apoio com peso, rótulos da régua.
- **Tinta apagada** (#5b625e): texto secundário, cabeçalhos de tabela, notas.
- **Borda de campo** (#858c88): contorno de campos de formulário, com contraste de 3,4:1 sobre o branco (WCAG 1.4.11).
- **Linha** (#dcdfdc) e **linha forte** (#d2d6d3): divisões da régua, bordas de botão secundário e de menus flutuantes.
- **Linha fraca** (#eceeed): divisões entre linhas de tabela.
- **Folha** (#ffffff): fundo de toda a área de trabalho. **Fundo cinza** (#f3f4f2) só em hover de linha e no rodapé das janelas.

### Estado (não conta como acento)
- **Atenção** (fundo #fdf1df, borda #efc88f, texto #7a3c06; tokens `--atencao-fundo`, `--atencao-borda` e `--atencao-texto`): bloco "Precisa de atenção" do Painel e do Estoque, avisos em linha, selos "vence em 8 dias", "abaixo do mínimo", "usar logo", "expedir logo".
- **Erro** (#b42318; fundo #fdecea, borda #f2b8b1, texto #7a1d14): mensagens de erro, ação de excluir, selos "vencido" e "descartar".
- **Informação** (fundo #e8eef8, borda #bccde9, texto #183f7a): avisos informativos, selo "repor".

### Named Rules
**A regra dos três papéis do verde.** O verde é casco, ação ou seleção. Não colore números, títulos, cartões nem gráficos de mais de uma série.

**A regra do estado com forma.** Estado nunca depende só de cor: todo selo tem texto e ícone (triângulo para atenção, círculo com x para erro), a aba ativa tem borda ou sublinhado, o item de menu ativo tem fundo branco e negrito.

**A regra do âmbar só para estado.** Informação neutra (saldo na agroindústria, lote totalmente expedido) usa fundo cinza, nunca o âmbar dos alertas.

**A regra do amarelo dos avisos.** Todo aviso tem o fundo amarelo claro, sempre pelos tokens de atenção e nunca por cor escrita direto: o bloco "Precisa de atenção" usa `.quadro-atencao` (fundo, borda de 1 px, canto de 6 px e triângulo no título) e o aviso em linha usa `.alerta--atencao` com o rótulo `<strong class="alerta__rotulo">Atenção.</strong>`. O teste `frontend/tests/avisos.test.js` (`npm.cmd test`) falha se o fundo, a borda, o ícone ou o rótulo sumirem.

## Typography

**Fonte única:** Archivo, variável de 400 a 800 e de 62% a 125% de largura, servida do próprio projeto (`frontend/public/fonts/archivo-latin.woff2`, licença OFL ao lado), com reserva Segoe UI e system-ui. Funciona sem internet.

**Caráter:** uma grotesca de origem industrial, firme e legível em tamanho pequeno. A variação de largura dá voz própria sem trocar de família.

### Três larguras
- **Larga, 118%** (`--largura-titulo`, peso 760 em `--peso-titulo`): `h1`, `h2`, números de destaque da régua, nome do sistema no menu e no login, título do Lançar.
- **Normal, 100%:** texto corrido, rótulos, botões e formulários.
- **Estreita, 88%** (`--largura-tabela`): tabelas e etiqueta do lote.

### Hierarchy
- **Destaque** (760, 36 px, larga): números principais da régua. 30 px no celular.
- **Título** (760, 32 px, larga, 1,08): o `h1` de cada tela. 26 px no celular.
- **Grande** (24 px): etiqueta grande da ficha.
- **Seção** (720, 20 px, larga): `h2`.
- **Subtítulo** (18 px): `h3`, títulos de seção de lista e marcos da cadeia.
- **Corpo** (400, 16 px, 1,5): texto corrido, até 68ch.
- **Compacto** (15 px): texto de tabela e textos secundários.
- **Rótulo** (600, 14 px): rótulos de campo e da régua, botões de texto.
- **Meta** (13 px) e **mini** (12 px): cabeçalhos de tabela, notas e selos. Nada abaixo de 12 px.

### Named Rules
**A regra da escala fechada.** Só os dez tamanhos acima (`--tipo-mini` a `--tipo-destaque`). Nenhum `font-size` solto. No celular, `--tipo-titulo` e `--tipo-destaque` diminuem pelo próprio token.

**A regra do número em coluna.** Todo número usa `tabular-nums` e não quebra linha (`.numero`); toda quantidade aparece com a unidade, e o título da coluna de número fica alinhado à direita, junto do número.

## Layout

**Computador.** Menu verde de 252 px à esquerda e folha branca à direita. O menu abre com o botão Lançar e se divide em Operação (Início, Recebimentos, Lotes de produção, Expedições, Estoque, Rastreabilidade), Gestão (Painel, Custo de matéria-prima), Cadastros e Administração (Usuários, Auditoria, Empresa), todos com ícone. Cada nível vê só os itens que pode abrir, e grupo vazio some. No topo à direita ficam o botão Ajuda, com o ícone de interrogação, o sino dos alertas e o menu do usuário, que guarda Minha conta (e Dados da empresa, só leitura, para quem não edita a empresa) e a Central de ajuda; Sair fica ao lado. O item atual fica marcado também nas telas internas (ficha, formulário).

**Celular.** Topo com o símbolo, o nome da empresa, o botão Ajuda (só o ícone, com alvo de 44 px) e o sino. Barra fixa embaixo com Painel, Lotes, Lançar, Estoque e Mais; Mais abre o menu completo, com a conta e o Sair no fim.

**Telas.** O conteúdo fica num contêiner centralizado de até 1240 px (`--largura-pagina`); formulários de página inteira ficam com até 760 px (`--largura-formulario`). Cada tela abre com `CabecalhoPagina`: título, uma frase e "Como funciona", com a ação principal à direita (embaixo, em largura total, no celular). Em seguida, a barra de filtros, fora das seções. Listas abrem com um título de seção que traz a contagem e o período ("41 lotes", "todo o histórico"). Espaçamento em degraus de 4 px (`--espaco-1` a `--espaco-7`); seções separadas por 24 px. Tabelas viram cartões compactos até 768 px: a primeira coluna é o título do cartão, a coluna de destaque (o produto, a matéria-prima, o cliente) vem logo abaixo, o menu de três pontos fica no canto direito e os demais dados ficam em duas ou três colunas de rótulo e valor. Grades de formulário viram uma coluna abaixo de 700 px. Nenhuma rolagem lateral em 390 px.

## Elevation & Depth

Plano por padrão. Seções se separam por traço de tinta e linhas finas, não por sombra. A única sombra (`--sombra-md`) é de quem flutua sobre a página: Lançar, menu do usuário, Mais ações, Exportar, janelas, avisos e o link "Pular para o conteúdo" quando recebe foco.

### Shadow Vocabulary
- **Flutuante** (`box-shadow: 0 8px 24px rgba(22, 26, 24, 0.14), 0 1px 3px rgba(22, 26, 24, 0.08)`): só para elementos sobrepostos.
- **Véu** (`rgba(22, 26, 24, 0.5)`): fundo atrás das janelas e da folha do Lançar no celular.

### Named Rules
**A regra do plano.** Nada que está parado na página tem sombra.

## Shapes

Cantos de etiqueta: 3 px na etiqueta do lote e nos selos, 4 px em botões, campos e alertas da página, 6 px nos menus flutuantes, janelas, blocos repetidos de formulário e no quadro de atenção. Pílulas não são usadas; círculos só no furo da etiqueta, nos marcos da cadeia, na numeração do Lançar e no avatar. Bordas de 1 px; a etiqueta do lote de produção tem traço de 1,5 px (2 px na versão grande); o traço de seção tem 2 px.

## Components

### Etiqueta do lote (`components/ui/EtiquetaLote.vue`)
A assinatura da interface. Borda de etiqueta, furo à esquerda, Archivo estreita em negrito, números alinhados e sem quebra. Duas variantes: lote de produção (traço forte em tinta, link para a ficha, hover verde) e lote do fornecedor (`origem`, traço leve em tinta apagada, sem link). Versão `grande` como título da ficha. No celular, a etiqueta que é link ganha área de toque invisível de 44 px de altura.

### Seção (`.cartao` e `.secao-cab` em `base.css`)
Uma seção é um trecho da folha que começa com o traço de tinta de 2 px e o título logo abaixo. `.secao-cab` é o cabeçalho de lista: título com a contagem à esquerda e o período ou contexto à direita. Dentro de uma seção, a régua usa linha fina em vez do traço.

### Régua de números (`.regua` em `base.css`)
Números lado a lado separados por linhas finas, sobre o traço de seção; segunda linha (`.regua__linha--secundaria`) para os secundários; rodapé com "Como cada número é calculado". Empilha abaixo de 860 px, com a linha secundária e a variante `.regua--compacta` em duas colunas.

### Cadeia (`.cadeia`, `.marco` em `base.css`)
Lista ordenada vertical com três marcos (origem, produção, destino), cada um com círculo verde sobre uma linha contínua na margem. Usada nas três consultas de rastreabilidade.

### Tabela (`.tabela` em `base.css`, `TabelaCadastro.vue`)
Linhas de 52 px (`--altura-linha`), para caber o botão de 44 px; Archivo estreita, cabeçalho em 13 px que fica preso sob o topo ao rolar (`cabecalho-fixo`). Coluna de número alinhada à direita, título incluído. Última coluna "Ações", alinhada à direita. No celular, cartão compacto (`colunasCelular` define duas ou três colunas, `destaque` a coluna que sobe para o alto).

### Barra de filtros (`components/ui/BarraFiltros.vue`)
Busca principal sempre visível (slot `principal`) e os demais filtros ao lado. No celular, os demais filtros se recolhem atrás do botão Filtrar, que mostra quantos estão ligados. "Limpar filtros" só aparece quando há filtro.

### Campo com busca (`components/ui/CampoBusca.vue`)
Mesma caixa de 44 px do campo comum, com a seta ▼ à direita e o × quando há valor. Digitar filtra sem diferenciar acento nem maiúsculas e destaca o trecho que combina. Na lista, o código vai em negrito antes do nome, e o detalhe (unidade, saldo, validade) fica numa segunda linha em cinza; item inativo leva o selo cinza "inativo". A lista abre sobre a página, com itens de 44 px (48 px no celular), e termina em "Mostrando N de T. Continue digitando para refinar." quando há mais, ou numa nota quando algo ficou de fora por um motivo, como os vencidos. Só aceita uma opção da lista: texto que não existe volta ao valor anterior com aviso logo abaixo. No celular, o campo sobe para o alto da tela ao abrir, para o teclado não cobrir a lista.

### Lançar (`components/navegacao/MenuLancar.vue`)
Abre "O que você vai registrar?" com os três registros numerados na ordem real do produto: Recebimento, Lote de produção, Expedição. No computador é um menu flutuante sob o botão; no celular, uma folha que sobe da barra inferior.

### Ações da linha (`components/ui/AcoesDaLinha.vue`)
Ver, Editar, Inativar/Reativar, Imprimir etiqueta e Excluir como ícones de 44 px, com dica visível no mouse e no foco e nome completo para leitor de tela ("Editar lote PAC-20260912-001"). Imprimir etiqueta (ícone de impressora) aparece quando `acoes.etiqueta` vem verdadeiro e a tela passa `rotulo-etiqueta` com o nome completo ("Imprimir etiqueta do recebimento ENT-20260912-003"); hoje só a lista de recebimentos usa. Excluir fica por último, em vermelho, depois de uma linha fina. Cada botão só aparece quando o campo `acoes` do registro permite. Até 768 px, os ícones viram o menu de três pontos. A exclusão sempre confirma em `ConfirmarExclusao.vue`, com o código do registro e o que acontece.

### Mais ações (`components/ui/MenuAcoes.vue`)
Botão com três pontos. Guarda as ações da linha no celular e as ações de risco nas fichas, e explica quando uma ação não é possível. Abre sobre a página, para não ser cortado pela tabela, e navega por setas e Esc.

### Ler etiqueta (`components/etiquetas/LerEtiqueta.vue`)
Botão secundário "Ler etiqueta", com o ícone de QR Code, que só aparece para quem tem `etiquetas.ler`. Abre um diálogo com a câmera traseira e, embaixo, "Ou digite o código", que sempre funciona. Antes de ligar a câmera pela primeira vez, uma linha avisa que o navegador vai pedir permissão; se a permissão já foi dada, a câmera liga direto. Sem conexão segura (HTTPS), o diálogo abre só com a digitação. A câmera e o leitor em WebAssembly (`CameraDeLeitura.vue`, com o `.wasm` servido pelo próprio sistema) só carregam quando a câmera liga, e desligam ao fechar. O motivo de recusa aparece no próprio diálogo, em vermelho e com `role="alert"`, e a leitura continua; o código digitado fora do formato tem mensagem própria. A data da tela vai sempre na leitura. O conteúdo lido nunca aparece na tela nem vira link.

### Imprimir etiquetas (`components/etiquetas/ImprimirEtiquetas.vue`)
Diálogo que gera o PDF das etiquetas de recebimentos ou de lotes. Em cima, a lista dos registros (código e nome) com o campo de cópias de cada um, começando em 1. Embaixo, "Começar na etiqueta": a folha desenhada com as colunas e linhas que `GET /etiquetas/folha` informa, cada etiqueta com o desenho do formato real e alvo de 44 px. As anteriores à escolhida aparecem hachuradas (já usadas), as que vão receber etiqueta em verde e as livres em branco, com legenda ao lado. É um grupo de opções, e cada uma tem nome completo para leitor de tela ("Etiqueta 5, linha 2, coluna 2"). Enquanto a pessoa escolhe, uma linha diz quantas etiquetas e quantas folhas vão sair. Acima do limite do servidor, o aviso amarelo explica o que fazer e o "Gerar PDF" fica desligado. A nota lembra de imprimir em tamanho real (100%). O PDF baixa como arquivo, e o erro do servidor aparece no próprio diálogo.

### Quadro de atenção (`.quadro-atencao` em `base.css`)
O bloco "Precisa de atenção" do Painel e do Estoque, que lista o que repor, usar logo, expedir logo ou descartar. É a única caixa colorida parada na folha, porque é estado: fundo amarelo claro, borda de 1 px em âmbar, canto de 6 px, 24 px de respiro (16 px no celular), sem traço de seção e sem sombra. O título leva o triângulo em âmbar escuro (`.quadro-atencao__titulo`). Dentro dele, as linhas da lista se separam por linha âmbar, os selos "usar logo" e "expedir logo" ficam em fundo branco para aparecer sobre o amarelo, e "descartar" mantém o vermelho do erro. No Estoque, sem nada para conferir, o bloco volta a ser seção comum, sem amarelo e sem triângulo.

### Aviso em linha (`.alerta--atencao` em `base.css`)
Parágrafo de aviso dentro de formulários e fichas (saldo insuficiente, unidades diferentes, nota já importada, rendimento acima de 100%). Mesmo fundo e borda do quadro, canto de 4 px, texto em âmbar escuro, e sempre começa com o rótulo em negrito "Atenção." precedido do triângulo.

### Resumo de erros (`components/ui/ResumoErros.vue`)
Aviso no topo do formulário que diz quantos campos precisam de correção e lista cada um como link que leva o foco ao campo. Cada mensagem de campo tem ícone de alerta.

### Buttons
- **Shape:** 4 px, altura mínima de 44 px.
- **Principal:** verde ação com texto branco; hover em verde casco.
- **Secundário:** branco, borda linha forte, texto tinta; hover em linha fraca.
- **Perigo:** vermelho de erro; hover em erro escuro.
- **Botão de texto** (`.botao-link`): verde ação, 600, 36 px (44 px no celular), fundo verde seleção no hover.
- **Foco:** contorno de 3 px em verde foco, afastado 2 px; branco dentro do menu.

### Chips (`.etiqueta` em `base.css`)
- **Estilo:** 12 px, 700, canto de 3 px, sem quebra. Padrão verde seleção com borda verde; `--alerta` em cores de atenção com triângulo; `--erro` em cores de erro com círculo e x; `--aviso` em cinza.
- **Texto:** sempre por extenso ("vence em 8 dias", "vencido", "abaixo do mínimo"), nunca abreviado.

### Inputs / Fields
- **Style:** branco, borda de 1 px em borda de campo, 4 px, altura de 44 px, rótulo acima em 14 px 600, ajuda abaixo em 13 px. Exemplo de preenchimento vai na ajuda, não dentro do campo.
- **Focus:** borda verde ação mais o contorno de foco.
- **Error:** borda vermelha dupla, `aria-invalid`, mensagem com ícone abaixo, resumo no topo e foco levado ao primeiro campo com problema.

### Navigation
Menu lateral verde casco, itens de 40 px com ícone e texto em `#d9e6dd`; hover com branco translúcido; item atual em fundo branco, texto verde casco e negrito. Grupos com rótulo em `#a9c2b1`, sem caixa alta. Barra inferior no celular com itens de 56 px; o atual tem traço verde casco em cima e negrito.

### Estados (`EstadoCarregando.vue`, `TabelaCadastro.vue`)
Carregamento como esqueleto na forma do conteúdo, com frase visível do que está carregando, só depois de 150 ms. Lista que atualiza fica esmaecida em vez de sumir. Vazio sempre com próximo passo (limpar filtros ou o primeiro registro). Erro sempre com "Tentar de novo".

### Ajuda (`ComoFunciona.vue`) e volta (`LinkVoltar.vue`)
"Como funciona" é um botão recolhível com seta em SVG e `aria-expanded`, fechado por padrão. No fim do texto aberto, o link "Ver o passo a passo na central de ajuda" leva ao guia da tarefa (prop `topico`, também aceita pelo `CabecalhoPagina`), com 44 px de altura no celular. A caixa explica o porquê da tela; o passo a passo fica na central, sem repetir a caixa. O link de voltar tem seta em SVG escondida do leitor de tela e alvo de 32 px (44 px no celular).

### Central de ajuda (`views/ajuda/CentralDeAjudaView.vue`, `components/ajuda/TopicoDeAjuda.vue`)
Página de leitura, não de operação. Abre com o título, uma frase e o campo "Buscar na central de ajuda", com a contagem do que achou logo abaixo, anunciada ao leitor de tela. No computador, o índice das quatro partes (Primeiros passos, Passo a passo, Perguntas frequentes, Glossário) fica à esquerda, em 14rem, preso ao rolar, com o total de tópicos de cada uma; o texto fica à direita, numa coluna de até 72 caracteres. Até 1100 px, o índice sobe para cima do texto em duas colunas de botões de 44 px. Cada parte abre com o traço de tinta, o título e uma frase.

Cada tópico é um bloco recolhível, fechado por padrão, separado do próximo por linha fina: o título é um botão de largura total com a seta verde, que gira ao abrir (`aria-expanded`; sem animação para quem pede menos movimento). Aberto, mostra o texto com até 68 caracteres por linha, os passos numerados (número em negrito), o botão secundário "Abrir a tela" (largura total no celular) e as listas de links "Se não der certo" e "Relacionados", com alvo de 24 px no computador e 44 px no celular. Nome de botão ou campo aparece em negrito, como está na tela. O tópico "Níveis de acesso" traz o quadro `NiveisDeAcesso.vue`: "Você entra como", o que a pessoa pode fazer e a tabela dos três níveis, que no celular repete o nome do nível em cada célula.

Na busca, a palavra encontrada fica em negrito com sublinhado verde de 2 px, sem fundo colorido, e o trecho do texto onde ela aparece vem embaixo do título fechado. Sem resultado, a página mostra o que foi procurado, a linha "Tente uma destas palavras:" com três botões secundários e "Limpar a busca". `/ajuda/{id}` abre o tópico com o foco nele; um tópico que não existe, ou que o nível não vê, mostra o aviso azul no alto, e a central aparece inteira.

## Do's and Don'ts

### Do:
- **Do** mostrar todo código de lote com `EtiquetaLote`, em qualquer tela.
- **Do** usar os tokens de `base.css` para cor, tipo, espaço e canto; cor nova entra como token antes de ser usada.
- **Do** abrir cada seção com o traço de tinta e o título; abrir cada lista com a contagem e o período.
- **Do** usar `BarraFiltros`, `MenuAcoes` e `ResumoErros` em toda lista e formulário novos.
- **Do** escrever selos e rótulos por extenso, com singular e plural conforme o número (`plural()` e `formatarPrazo()`), e escrever o período (`descreverPeriodo()`).
- **Do** dar a todo alvo de toque pelo menos 24 px no computador e 44 px no celular.
- **Do** desenhar ícones em SVG com `aria-hidden="true"`.

### Don't:
- **Don't** usar cartões de indicador com número grande; números vão na régua.
- **Don't** empilhar caixas brancas com borda; a seção é um trecho da folha sobre o traço. A exceção é o quadro de atenção, que é amarelo porque é estado.
- **Don't** escrever a cor do aviso direto no componente (`#fdf1df`, `--laranja-100`); use `--atencao-fundo`, `--atencao-borda` e `--atencao-texto`.
- **Don't** pôr sombra em superfície parada, gradiente, faixa lateral colorida ou texto em caixa alta acima de títulos.
- **Don't** usar glifos de texto como ícone ("←", "✓", "×", "+") nem ponto médio como separador no texto das telas; use vírgula.
- **Don't** colorir com verde o que não é casco, ação ou seleção; nem usar âmbar ou vermelho fora de estado.
- **Don't** usar pílulas; o canto da interface é de etiqueta.
- **Don't** pôr Excluir ao lado de Editar com o mesmo peso; ações de risco vão para Mais ações.
- **Don't** escrever na tela como o sistema é construído ("registro operacional", "derivado"); escreva o que a pessoa faz.
