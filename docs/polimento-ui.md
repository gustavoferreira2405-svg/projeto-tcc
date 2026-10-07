# Polimento de UI e UX

Registro do polimento de interface do sistema de gestão da produção, rastreabilidade e custos. Serve para continuar o trabalho em outra sessão e como material para o artigo do TCC.

## Estado salvo

- Antes de qualquer alteração foi criada a tag `antes-do-polimento-ui` no commit `0465c1c` (branch `evolucao-completa`).
- Todo o polimento acontece na branch `polimento-ui`. Para voltar ao estado anterior: `git switch evolucao-completa` ou `git checkout antes-do-polimento-ui`.

## Regras do trabalho

- Só a camada de interface: estilos, layout, componentes visuais, textos da tela e estados de carregamento, vazio e erro.
- Backend, API, banco, regras de negócio, validação, rotas e dados trafegados não mudam.
- Preferência por mudar a base compartilhada (tokens, componentes comuns) em vez de tela por tela.
- Nenhuma funcionalidade removida e nenhum fluxo alterado sem consulta.
- Nenhuma dependência nova sem consulta.
- Lotes pequenos, cada um com build, testes, conferência das telas e commit próprio.

## Contexto do produto

Registrado em `PRODUCT.md`, na raiz do projeto, num levantamento de produto. Fatos confirmados com o autor em 06/10/2026:

- O uso se divide igualmente entre o computador do escritório e o celular ou tablet na produção.
- Quem mais usa tem pouca familiaridade com computador.
- Todas as telas entram na apresentação do TCC.

## Método

Guia principal: um roteiro de levantamento do produto, crítica heurística e auditoria técnica da interface.

Adaptações, declaradas para a avaliação ser reproduzível:

- O detector automático de anti-padrões não rodou, porque depende de um programa externo que não foi executado.
- No lugar do detector: um script que abre cada tela num Chrome sem interface, com perfil temporário, mede cada página e roda o axe-core 4.10.2. As medidas são alvos de toque, tamanhos de fonte, sombras, arredondamentos, gradientes, faixas laterais coloridas, texto em caixa alta, glifos usados como ícone, cartões aninhados e rolagem lateral. Junto, uma varredura no código-fonte do front.
- A crítica foi feita numa passada só, sem as duas avaliações independentes que o roteiro prevê.
- 24 telas, cada uma em 1366 px (computador) e 390 px (celular), com os dados de demonstração.

Prints de antes: `docs/polimento-ui/antes/`, um arquivo por tela e tamanho (por exemplo `painel-computador.jpg` e `painel-celular.jpg`).

## Diagnóstico (antes do polimento)

### Notas

| Avaliação | Nota | Faixa |
|---|---|---|
| Heurísticas de Nielsen (critique) | 26/40 | Aceitável |
| Auditoria técnica (audit) | 12/20 | Aceitável |

#### Heurísticas de Nielsen

| # | Heurística | Nota | Principal achado |
|---|---|---|---|
| 1 | Visibilidade do estado do sistema | 3 | Avisos de confirmação e alertas no cabeçalho funcionam. O carregamento é só uma linha de texto numa página vazia; o painel fica segundos assim. |
| 2 | Correspondência com o mundo real | 2 | O vocabulário do domínio é bom (lote de origem, procedência, expedição), mas o topo de cada tela traz textos escritos para a banca ("o primeiro dos três registros operacionais", "nenhum valor desta tela foi digitado") e siglas como MP. |
| 3 | Controle e liberdade | 3 | Cancelar, limpar filtros, aviso de alterações não salvas e confirmação antes de excluir. Sem desfazer depois de excluir. |
| 4 | Consistência e padrões | 3 | Componentes compartilhados. Cadastros abrem em janela e lotes e expedições em página; "Excluir" aparece em algumas linhas e em outras não, sem explicação. |
| 5 | Prevenção de erros | 3 | Listas só oferecem o que é válido (lotes com saldo, por validade), datas limitadas, saldo conferido. |
| 6 | Reconhecer em vez de lembrar | 3 | Menu com ícone e texto, sugestões de preenchimento. Selos abreviados ("8d") pedem interpretação. |
| 7 | Flexibilidade e eficiência | 2 | Importação de NF-e ajuda. Sem atalhos e sem ações em lote. |
| 8 | Estética e design minimalista | 2 | Toda seção dentro de um cartão branco com a mesma sombra; parágrafos explicativos longos; códigos e números quebrando em tabelas. |
| 9 | Reconhecer e se recuperar de erros | 3 | Mensagens em português, com o que fazer, e foco no primeiro campo com problema. |
| 10 | Ajuda e documentação | 2 | Dicas nos campos, "Como cada número é calculado" e "Primeiros passos". Não há ajuda reunida. |

#### Auditoria técnica

| # | Dimensão | Nota | Principal achado |
|---|---|---|---|
| 1 | Acessibilidade | 3 | axe sem violações nas 48 combinações. Alvos de toque abaixo de 24 px em links ("Esqueci minha senha", links de voltar). |
| 2 | Desempenho | 3 | Telas carregadas sob demanda; o gráfico só baixa no painel. O painel faz várias chamadas ao abrir, e no servidor de desenvolvimento elas são atendidas uma por vez. |
| 3 | Responsividade | 2 | Nada rola para o lado, mas o formulário de lote no celular põe o botão de salvar antes dos campos e espreme duas colunas em 390 px. |
| 4 | Tokens e tema | 2 | Há tokens de cor em `base.css`, mas 51 cores fixas em 16 arquivos, 149 declarações de tamanho de fonte e nenhuma escala de tipo ou de espaçamento. |
| 5 | Integridade da implementação | 2 | Vários padrões de interface genérica confirmados (lista abaixo). |

### Veredito de especificidade

Parcial. O conteúdo e algumas peças são do produto: a cadeia origem, produção e destino na rastreabilidade, o resumo "O que este lote vai gerar" no formulário de lote, o diagrama dos três registros no login e os alertas que dizem o que fazer. A linguagem visual em volta é de modelo de painel administrativo: barra superior verde-escura, menu branco com ícones, cartões brancos arredondados com sombra suave, três cartões de indicador com número grande e botões verdes. Trocando o texto, serviria para qualquer sistema. O verde em tudo é justamente o clichê do setor.

### Problemas priorizados

Gravidade: P0 impede a tarefa; P1 dificulta muito ou viola WCAG AA; P2 incomoda, mas há contorno; P3 acabamento.

| # | Problema | Onde | Gravidade | Critério | Comando |
|---|---|---|---|---|---|
| 1 | No celular, o resumo e o botão "Registrar lote" ficam antes dos campos; a pessoa preenche e precisa voltar ao topo. A grade de duas colunas espreme os campos em 390 px ("Selecione o pr", rótulos em três linhas). | `FormLoteView.vue` | P1 | Nielsen 7 e 8 | `adapt` |
| 2 | Alvos de toque menores que 24 px: "Esqueci minha senha" (21 px de altura) e os links de voltar (21 a 23 px). | `LoginView.vue`, telas de detalhe e formulários | P1 | WCAG 2.5.8 | `adapt` |
| 3 | O topo das telas explica a arquitetura em vez de orientar a tarefa ("O primeiro dos três registros operacionais...", "Nada aqui é lançado..."). Para quem tem pouca prática, é texto a mais antes do que interessa. | Cabeçalho de quase todas as telas | P1 | Nielsen 2 e 8 | `clarify`, `distill` |
| 4 | Códigos de lote e quantidades quebram no meio nas tabelas ("CA-" e "202609-368"; "129,135" e "kg" em linhas separadas). | `TabelaCadastro.vue`, Recebimentos, Estoque, Lotes, Expedições | P1 | Nielsen 8 | `layout`, `harden` |
| 5 | Identidade genérica: verde em todas as superfícies, gradiente no login, cartão branco com a mesma sombra e o mesmo raio de 10 px em toda seção, indicadores no molde de número grande com rótulo pequeno. | `base.css`, `AppLayout.vue`, `AcessoLayout.vue`, `PainelView.vue` | P2 | Integridade | nova direção visual, depois `colorize`, `quieter`, `layout` |
| 6 | Sem escala tipográfica: de 7 a 11 tamanhos de fonte por tela (de 11 a 28 px, com valores como 11,2, 13,3 e 16,8). | Todo o front | P2 | Integridade | `typeset` |
| 7 | Carregamento é só "Carregando…" numa página vazia. O painel passa segundos assim. | Painel, listas, detalhes | P2 | Nielsen 1 | `harden` |
| 8 | Abreviações e plurais artificiais: "8d", "lote(s)", "matéria(s)-prima(s)", "MP". | Estoque, Recebimentos, Painel | P2 | Nielsen 2 e 6 | `clarify` |
| 9 | Ações de linha repetidas: "Editar" e "Excluir" em cada linha das listas. Em Recebimentos, "Excluir" some em algumas linhas sem explicar por quê. | Recebimentos e listas de cadastro | P2 | Nielsen 4 | `clarify`, `layout` |
| 10 | Rastreabilidade em grade de cartões iguais; o mesmo cliente aparece em dois cartões quando recebeu duas entregas. A tela mais característica do sistema tem o desenho mais genérico. | `CadeiaMontante.vue`, `ListaJusante.vue` | P2 | Nielsen 8 | `layout` e o movimento próprio da nova direção |
| 11 | 51 cores fixas fora dos tokens, em 16 arquivos. | Componentes e telas | P2 | Integridade | `colorize` |
| 12 | Glifos de texto no lugar de ícones: "←" nos links de voltar, "↓ foi para", "×", "✓" e "i" nos avisos. O leitor de tela lê "seta para a esquerda". | Formulários, detalhes, avisos | P3 | Integridade | `polish` |
| 13 | Faixa lateral colorida para destacar (matéria-prima principal na rastreabilidade, cartões de cliente no recall). | `CadeiaMontante.vue`, `ListaJusante.vue` | P3 | Integridade | `quieter` |
| 14 | Texto abaixo de 12 px no contador do sino e nos selos (11 a 11,2 px). Rótulo em caixa alta acima do nome no login ("AGROINDÚSTRIA"). | `AppLayout.vue`, selos, `AcessoLayout.vue` | P3 | Legibilidade | `typeset` |
| 15 | Botão "Rastrear" com a mesma largura do campo, mais chamativo que o próprio código consultado. | `RastreabilidadeView.vue` | P3 | Hierarquia | `layout` |

Contagem: nenhum P0, 4 P1, 7 P2, 4 P3.

### Personas

- Operador na produção (persona do projeto: pouca prática com computador, celular na mão, em pé): o botão de salvar do lote no topo, campos espremidos, tabelas de 25 linhas no celular e selos como "8d".
- Jordan, primeira vez: textos sobre "registros operacionais" e "derivado", siglas "MP", termo "recall" sem explicação na própria tela.
- Sam, teclado e leitor de tela: glifos lidos em voz alta ("seta para a esquerda Lotes de produção") e alvos pequenos. Foco visível, abas por teclado e anúncios de troca de página funcionam.

### O que já está bom

- Nenhuma violação do axe em 48 combinações de tela e tamanho, e nenhuma rolagem lateral.
- Foco visível, abas no padrão WAI-ARIA, anúncio de troca de página e de avisos para leitor de tela.
- Aviso antes de sair com alterações não salvas, foco no primeiro erro e mensagens de erro em português com o que fazer.
- Peças próprias do produto que valem como ponto de partida da nova identidade: o resumo "O que este lote vai gerar", a cadeia da rastreabilidade, o diagrama dos três registros no login e os alertas com ação.
- Números alinhados em colunas (`tabular-nums`) e datas e valores no formato brasileiro.

## Direção visual

### Como foi derivada

As opções de direção foram montadas à mão e mostradas num quadro visual. Sem geração de imagem, o caminho é sem comp: a ambição fica registrada no contrato abaixo.

- Mecanismo do produto: três registros geram tudo, e cada número mostra de onde veio.
- Cena real: escritório de uma fábrica pequena, sob luz fria, e sala de produção com celular na mão. Força tema claro.
- Lugar-comum do setor, evitado: verde, folha e cartões arredondados com sombra (o visual anterior). Oposto previsível, também evitado: painel escuro de "sala de controle".
- Candidatos do mundo da agroindústria, em ordem de ressonância: etiqueta de lote impressa na caixa; nota fiscal e ficha de inspeção; mapa rodoviário e o caminho da fazenda ao cliente; caixas plásticas de colheita e suas cores; câmara fria e aço inox; embalagens de polpa com cor por sabor; caderno de produção da fábrica.
- Opções apresentadas: A. Etiqueta do lote; B. Rota da produção; C. padrão de mercado como saída.

Escolha do autor em 06/10/2026: **A. Etiqueta do lote, com o verde da identidade anterior** no lugar do azul de carimbo proposto. A fonte é baixada para dentro do projeto.

### Contrato da direção

- **Tese.** Cada lote é uma etiqueta que prova de onde veio. O código do lote é o objeto central da interface, e cada tela é a ficha que acompanha essa etiqueta. Recusa o painel de cartões iguais com sombra, intercambiável com qualquer sistema.
- **Mundo próprio.** Etiqueta térmica e ficha do lote. Fundo claro neutro, superfícies brancas separadas por linha fina e sem sombra, cantos quase retos. O verde-escuro é o casco: o menu lateral inteiro. O verde médio é a ação principal e a seleção. Tinta escura para o texto, vermelho e âmbar só para estado. Letra Archivo, uma família só, mais estreita nas tabelas, com números alinhados em coluna.
- **História.** O operador encontra o lote e lança rápido, no computador e no celular. O gestor vê primeiro o que precisa de atenção. Na banca, a etiqueta e a cadeia mostram a rastreabilidade de relance.
- **Primeira tela (painel).** Menu lateral verde-escuro com o símbolo no topo; área de trabalho clara. Título, uma frase e "Como funciona". Logo abaixo, "Precisa de atenção" como lista, com o código de cada lote em etiqueta e a ação escrita. Depois os filtros com Exportar, uma régua de números sem cartões (volume, rendimento, custo por unidade) e o gráfico numa superfície plana.
- **Movimento próprio.** O código do lote sempre como etiqueta, igual em tabelas, alertas, rastreabilidade e detalhe; clicar abre a ficha. Na rastreabilidade, a cadeia é uma linha na margem da ficha com três marcos: origem, produção e destino.
- **Forma.** Etiqueta do lote, primeira da lista de candidatos. Sem chave de sorteio, porque o `concept-seed` não rodou.
- **Fechamento.** unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance.

## Lotes de aplicação

### Lote 1: base visual (`typeset`, `colorize`, `quieter`)

O que mudou e por quê:

- **Fonte.** Archivo, variável de 400 a 700 e de 75% a 100% de largura, servida do próprio projeto (`frontend/public/fonts/archivo-latin.woff2`, 88 KB, com a licença OFL ao lado). Funciona sem internet. Conferido no navegador: carrega do projeto, tem números tabulares (1111 e 0000 com a mesma largura) e a largura de 88% encurta o código `PMA-20260703-001` de 147 para 132 px.
- **Escala de tipo.** Dez papéis com nome (`--tipo-mini` 12 px até `--tipo-destaque` 36 px) no lugar de 21 valores soltos. Um script trocou 134 declarações em 37 componentes, sem nenhum valor fora do mapa. Nenhum texto fica abaixo de 12 px (antes havia 11 e 11,2 px). Todo controle herda a fonte, o que eliminou o 13,33 px padrão do navegador. Critério: integridade e legibilidade (Nielsen 8; WCAG 1.4.4).
- **Cores.** Verde da marca mantido (`#123F24` e `#1F6B3B`) com papéis definidos: casco, ação e seleção. Neutros sem o tom esverdeado de antes, para o verde não tingir tudo. Seleção de texto e cursor de digitação com a cor da marca.
- **Forma.** Raios de 10 e 6 px viraram 6 e 4 px (cantos de etiqueta). A sombra dos cartões saiu; a separação é feita por linha fina. Sombra só para o que flutua (menus, janelas, avisos).
- **Espaçamento.** Escala de 4 em 4 px (`--espaco-1` a `--espaco-7`).
- **Casco.** O menu lateral virou a coluna verde-escura, contínua da marca até o fim, e a barra de cima ficou clara. Item atual em branco com negrito, para não depender só da cor (WCAG 1.4.1). Foco branco dentro do menu. No celular, a marca fica num bloco verde no canto, porque o símbolo é branco e sumia no fundo claro.
- **Login.** Sem gradiente; verde chapado. Os três registros do diagrama viraram etiquetas brancas. "Agroindústria" sem caixa alta.

Verificado: build sem erro; 295 testes do backend passando (backend não foi alterado); axe sem violações em 8 telas, no computador e no celular; nenhuma rolagem lateral.

### Lote 2: o movimento próprio, etiqueta do lote e cadeia (`layout`, `harden`)

- **Etiqueta do lote** (`components/ui/EtiquetaLote.vue`). O código do lote virou um objeto único, com borda de etiqueta e o "furo" à esquerda, letra estreita, números alinhados e sem quebra de linha. Duas variantes: lote de produção, com traço forte e link para a ficha; lote do fornecedor, com traço leve. Aplicada em 12 telas e componentes: alertas, lotes, recebimentos, estoque (as duas abas), expedições (lista e detalhe), custos, detalhe do lote (onde é o próprio título), código previsto no formulário de lote e as três consultas de rastreabilidade. Resolve o problema 4 para os códigos e dá ao usuário uma forma única para reconhecer um lote em qualquer tela (Nielsen 4 e 6).
- **Rastreabilidade por lote como ficha** (`CadeiaMontante.vue`). A grade de cartões iguais virou a ficha do lote: etiqueta grande, produto, datas e o que ainda está na agroindústria; abaixo, a cadeia como uma linha vertical com três marcos (origem, produção, destino), numa lista ordenada. Origem em linhas, com o lote do fornecedor em etiqueta. Destino agrupado por cliente: quem recebeu duas entregas aparece uma vez, com as duas na tabela. A faixa lateral verde e as setas "↓" saíram. Resolve os problemas 10 e 13.
- **Números sem quebra.** Toda quantidade com unidade (`.numero`) fica numa linha só, e as tabelas usam a largura estreita da Archivo (88%), o que devolveu à lista de recebimentos a altura original (1.630 px) sem quebrar código nem quantidade.
- Selos de alerta com canto de etiqueta (3 px) em vez de pílula.

Verificado: build sem erro; axe sem violações em 12 telas, no computador e no celular; nenhuma rolagem lateral.

### Lote 3: menos cartões, uma régua de números (`quieter`, `distill`, `layout`)

- **Régua de números** (estilo compartilhado em `base.css`). Os três cartões de indicador com número grande, o padrão mais típico de painel gerado, viraram uma superfície única: números principais lado a lado, separados por linhas finas, e os secundários numa segunda linha. Números em tinta escura, não em verde. Aplicada no painel, no detalhe do lote (que tinha caixas cinza dentro do cartão), no recall e na consulta por cliente.
- **Painel.** Filtros fora do cartão, como barra de ferramentas. De 7 superfícies empilhadas para 2 (números e gráfico), mais o aviso de atenção. "em 42 lote(s)" virou "em 42 lotes"; "Custo de MP" virou "Custo de matéria-prima" (Nielsen 2).
- **Recall e consulta por cliente** na mesma linguagem da ficha do lote: etiqueta no topo, régua com o alcance e a cadeia com marcos. Os cartões de cliente com faixa lateral laranja viraram linhas; os códigos recebidos aparecem como etiquetas. A caixa laranja de borda grossa e a caixa azul do cliente saíram.
- Avisos de atenção com borda fina (1 px) em vez de 2 px.
- A cadeia, a ficha e a régua passaram a ser estilos compartilhados, usados pelas três consultas de rastreabilidade.

Verificado: build sem erro; axe sem violações em 6 telas, no computador e no celular; 2 a 4 cartões por tela, contra 4 a 7 antes.

### Lote 4: textos que orientam a tarefa (`clarify`)

- **Uma frase útil no topo de cada tela, e "Como funciona" recolhível** (`components/ui/ComoFunciona.vue`, escolha do autor). O texto de cada tela agora diz o que se faz ali ("Registre cada entrega de matéria-prima que chega à agroindústria", "Descubra de onde veio e para quem foi cada lote"). A explicação de antes, escrita para a banca, não foi apagada: ficou no "Como funciona", um botão com `aria-expanded` e a seta desenhada em SVG, fechado por padrão. Aplicado em 13 telas: painel, recebimentos, lotes (lista e formulário), expedições, estoque, rastreabilidade, custos, clientes, fornecedores, usuários e auditoria. Resolve o problema 3 (Nielsen 2 e 8).
- **Termos explicados onde aparecem.** "Recall" ganhou definição no "Como funciona" da rastreabilidade (recolhimento de um produto que já saiu), como pedia a persona de primeira vez.
- **Por que algumas linhas não têm "Excluir"** (problema 9). Em Recebimentos, quando a página tem entregas já usadas em lote, uma nota abaixo da tabela explica: são a origem registrada desses lotes, e o caminho é Editar. A regra é a mesma do backend, que já recusava a exclusão; nada mudou nela.
- **Abreviações e plurais artificiais** (problema 8). Os selos "8d" viraram "vence em 8 dias", "vence amanhã", "vence hoje" ou "vencido"; na lista de alertas, "vencido há 19 dias". "MP" e "MP/un." viraram "matéria-prima" e "custo por unidade" em colunas, rótulos e gráfico. "lote(s)", "entrega(s)", "vencido(s)" e "matéria(s)-prima(s)" viraram singular ou plural conforme o número (`plural()` e `formatarPrazo()` em `useFormatacao.js`). As mensagens de erro que vêm do backend ainda usam "(s)" e ficam como estão, porque o backend está fora do escopo.
- **Custos na linguagem da régua.** Os três cartões de indicador da tela de custos, que tinham ficado fora do lote 3, viraram a régua de números, com "O que este custo inclui" no rodapé dela. Filtros fora do cartão, como no painel. Os estilos do rodapé da régua passaram para `base.css`.
- **Selos com um estilo só.** O selo (`.etiqueta`) estava copiado em quatro telas, com canto de pílula. Agora é um estilo compartilhado em `base.css`, com canto de etiqueta (3 px) e sem quebra de linha, o que corrigiu o selo de validade que se partia em duas linhas na coluna estreita de Recebimentos.

Verificado: build sem erro; 295 testes do backend passando; axe sem violações em 12 telas no computador e no celular, também com o "Como funciona" aberto; nenhuma rolagem lateral.

### Lote 5: carregamento, vazio e erro (`harden`, `onboard`)

- **Carregamento com a forma do conteúdo** (`components/ui/EstadoCarregando.vue`). No lugar de "Carregando…" numa página vazia, um esqueleto no formato do que vai aparecer: régua de números no painel, linhas de tabela nas listas e no estoque, página nas telas de detalhe e nos formulários. Sempre com uma frase visível dizendo o que está sendo carregado ("Calculando os números do período…", "Carregando o lote…"), anunciada ao leitor de tela (`role="status"`). Só aparece depois de 150 ms, para não piscar em carregamentos rápidos, e não pulsa para quem pede menos movimento. Aplicado em 9 telas e na tabela compartilhada. Resolve o problema 7 (Nielsen 1).
- **Lista que atualiza sem sumir.** Ao filtrar ou trocar de página, a tabela continua na tela, esmaecida e marcada como ocupada (`aria-busy`), em vez de ser trocada por um texto. O leitor de tela ouve "Atualizando a lista".
- **Vazio com próximo passo** (`onboard`). Quando há filtro, a lista vazia oferece "Limpar filtros" (`limparFiltros()` em `useCrud`, mais Lotes, Expedições e Custos). No primeiro uso, oferece a ação que começa o trabalho: "Registrar o primeiro recebimento" (com "Importar nota fiscal" ao lado), "Registrar o primeiro lote", "Registrar a primeira expedição", "Cadastrar o primeiro cliente" e equivalentes, respeitando o perfil (quem não pode cadastrar não vê o botão). Lotes passou a distinguir "nenhum lote para os filtros" de "nenhum lote registrado ainda".
- **Erro com saída.** As listas e as telas de detalhe mostram a mensagem com "Tentar de novo". A tela de detalhe da expedição não limpava o erro anterior ao recarregar; agora limpa.
- **Título da página sempre presente.** Detalhe do lote e da expedição ficavam sem `h1` enquanto carregavam ou quando davam erro; agora têm um título para leitor de tela nesses estados.
- Selo "inativo" em Clientes em cinza (estava verde desde o lote 4, quando o selo virou estilo compartilhado).

Como foi verificado: o script de captura ganhou três opções que mexem só no navegador de teste: segurar as chamadas da API (para fotografar o carregamento), bloquear uma chamada (para fotografar o erro) e rodar um filtro sem resultado (para fotografar o vazio). Build sem erro; 295 testes do backend passando; axe sem violações em 14 telas no estado normal e nos estados de carregamento, vazio e erro, no computador e no celular.

### Lote 6: celular e alvos de toque (`adapt`)

- **Formulário de lote no celular** (problema 1). Abaixo de 1.024 px, o resumo "O que este lote vai gerar" e o botão "Registrar lote" subiam para antes dos campos; agora ficam no fim, na ordem em que a pessoa preenche. A regra para telas de até 700 px estava quebrada (aplicava `align-self` em vez de mudar as colunas), por isso as grades de duas e três colunas ficavam espremidas em 390 px; agora viram uma coluna. A opção "Principal" ganhou alvo de 44 px e marcador de 24 px.
- **Links de voltar** (`components/ui/LinkVoltar.vue`, problemas 2 e 12). O glifo "←", lido em voz alta como "seta para a esquerda", virou uma seta desenhada em SVG e escondida do leitor de tela. O alvo passou de 21 a 23 px para 32 px no computador e 44 px no celular, com fundo ao passar o mouse. Aplicado no detalhe do lote, no detalhe e no formulário da expedição e na importação de NF-e.
- **"Esqueci minha senha"** (problema 2) com o mesmo tratamento: de 21 px para 32 px no computador e 44 px no celular.

Medido: nenhum alvo interativo abaixo de 24 px nas telas afetadas (antes eram 9 combinações de tela e tamanho); no celular, sobra só o campo de arquivo da importação, escondido de propósito atrás da área de soltar arquivo, que é o alvo real. Build sem erro; 295 testes do backend passando; axe sem violações; nenhuma rolagem lateral.

### Lote 7: acabamento (`polish`)

- **Ícones desenhados no lugar de glifos** (problema 12). Os avisos que aparecem no canto da tela usavam "✓", "i", "!" e "×" como texto; agora são ícones em SVG, escondidos do leitor de tela (o botão de fechar continua com o nome "Fechar aviso"), e o botão de fechar passou de 28 para 32 px. O "+" de "Adicionar matéria-prima" e "Adicionar lote" também virou ícone. Sobra um único "×", que é sinal de multiplicação dentro de uma frase ("quantidade × preço da entrega") e é lido como "vezes".
- **Cores fixas viraram tokens** (problema 11). Tokens de estado em `base.css`: atenção, erro e informação, cada um com fundo, borda e texto; mais `--verde-200`, `--verde-300`, `--vermelho-700`, `--veu` (fundo das janelas) e dois tons do menu lateral. Das 44 cores escritas à mão fora dos tokens, ficaram só as do símbolo da marca, os brancos translúcidos sobre fundo escuro e as cores de reserva do gráfico.
- **Gráfico em uma cor só.** Ao trocar o indicador, a linha ficava azul ou laranja com o preenchimento verde, e o laranja sugeria alerta onde não havia. Agora o gráfico usa o verde da marca, com o preenchimento derivado da cor da linha, e lê as cores e os cinzas dos tokens em tempo de execução (`chartjs.js`), sem segunda tabela de cores.
- **Abas em segmento** com borda na aba ativa, além do fundo branco, para a seleção não depender só de cor (WCAG 1.4.1).
- Selos de situação e o selo de formato do menu Exportar com canto de etiqueta (3 px) em vez de pílula, como o resto.
- No celular, os seletores "Indicador" e "Agrupar" do gráfico ficam um embaixo do outro; lado a lado, cortavam o texto ("Volume produz").

Verificado: build sem erro; 295 testes do backend passando; axe sem violações nas 48 combinações de tela e tamanho, com os três tipos de aviso abertos no painel.

### Correções encontradas no fechamento

- **Telas públicas abertas pelo endereço caíam no login** (commit `b5d7e3a`). Abrir `/criar-conta`, `/esqueci-senha` ou `/redefinir-senha` (o link do e-mail de nova senha) direto pelo endereço levava ao login. Antes de o roteador resolver a rota, o `App.vue` montava o layout interno, que pedia os alertas de estoque sem token; o 401 era tratado como sessão perdida. O defeito veio com os alertas visíveis (commit `04877f3`), não com o polimento, e por isso os prints de antes de "criar conta" e "esqueci minha senha" mostram a tela de login. Agora o layout só é escolhido depois de a rota ser resolvida, e os alertas só são buscados com sessão ativa.
- **Botão "Rastrear"** (problema 15, commit `725754d`). Ocupava metade da largura porque a coluna automática da grade absorvia o espaço livre; voltou ao tamanho do texto.
- Contato e CNPJ dos clientes, na cadeia e no recall, separados por " · " (estavam colados).

## Fechamento (depois do polimento)

Reavaliação com os mesmos instrumentos do diagnóstico: as 24 telas nos dois tamanhos, axe-core 4.10.2, o script de medidas e a leitura dos prints. `critique` e revisão final feitos num contexto só (execução degradada, como no diagnóstico). Prints de depois: `docs/polimento-ui/depois/`, com os mesmos nomes de arquivo dos prints de antes.

### Notas

| Avaliação | Antes | Depois |
|---|---|---|
| Heurísticas de Nielsen (critique) | 26/40, Aceitável | 33/40, Bom |
| Auditoria técnica (audit) | 12/20, Aceitável | 15/20, Bom |

#### Heurísticas de Nielsen

| # | Heurística | Antes | Depois | O que mudou e o que falta |
|---|---|---|---|---|
| 1 | Visibilidade do estado do sistema | 3 | 4 | Esqueleto com frase do que está carregando, lista que esmaece ao atualizar, erro com "Tentar de novo". |
| 2 | Correspondência com o mundo real | 2 | 3 | Topo das telas fala da tarefa; "8d", "MP" e "(s)" por extenso; recall explicado. Falta: mensagens que vêm do backend ainda usam "(s)", e "Recall" segue como nome de aba. |
| 3 | Controle e liberdade | 3 | 3 | "Limpar filtros" na lista vazia. Continua sem desfazer depois de excluir (seria funcionalidade nova). |
| 4 | Consistência e padrões | 3 | 4 | Etiqueta do lote, régua, selos, estados, links de voltar e "Como funciona" iguais em todas as telas; "Excluir" ausente agora explicado. Cadastros em janela e lotes em página continuam (mudar seria mudar fluxo). |
| 5 | Prevenção de erros | 3 | 3 | Sem mudança; já era bom. |
| 6 | Reconhecer em vez de lembrar | 3 | 4 | O lote tem uma forma só em qualquer tela; selos sem abreviação. |
| 7 | Flexibilidade e eficiência | 2 | 2 | Sem atalhos nem ações em lote; fora do escopo de interface. |
| 8 | Estética e design minimalista | 2 | 3 | Sombras de 175 para 42 (só o link de pular, fora da tela), régua no lugar de cartões de indicador, textos longos recolhidos. Cada seção ainda vive numa superfície branca, e as listas no celular são longas. |
| 9 | Reconhecer e se recuperar de erros | 3 | 4 | Erro de lista e de detalhe com saída; vazio com próximo passo. |
| 10 | Ajuda e documentação | 2 | 3 | "Como funciona" em 13 telas, ao lado da tarefa. Não há uma ajuda reunida. |
| | **Total** | **26** | **33** | |

#### Auditoria técnica

| # | Dimensão | Antes | Depois | Evidência |
|---|---|---|---|---|
| 1 | Acessibilidade | 3 | 3 | axe sem violações nas 48 combinações e nos estados de carregamento, vazio e erro; alvos abaixo de 24 px de 18 para 2 (os dois são o campo de arquivo escondido de propósito atrás da área de soltar); glifos lidos em voz alta removidos; seleção sem depender só de cor; `h1` em todos os estados. Fica em 3 porque não houve teste com leitor de tela real nem com zoom de 200%. |
| 2 | Desempenho | 3 | 3 | Fonte própria de 88 KB com `font-display: swap`; telas e gráfico sob demanda. O painel ainda faz várias chamadas ao abrir. |
| 3 | Responsividade | 2 | 3 | Formulário de lote corrigido no celular, controles do gráfico empilhados, alvos de 44 px no celular, nenhuma rolagem lateral. Tabelas longas empilhadas continuam extensas. |
| 4 | Tokens e tema | 2 | 3 | Escala de tipo de 10 passos (de 17 tamanhos soltos para os 10 da escala), escala de espaço, tokens de estado; das 44 cores fixas restam as da marca e as de reserva do gráfico. Sem tema escuro, por decisão de produto (o PRODUCT.md pede tema claro). |
| 5 | Integridade da implementação | 2 | 3 | Nenhum gradiente, caixa alta, faixa lateral ou glifo-ícone; cartões de indicador substituídos. A superfície branca por seção é o que ainda lembra painel genérico. |
| | **Total** | **12** | **15** | |

### Problemas do diagnóstico

| # | Problema | Situação | Lote |
|---|---|---|---|
| 1 | Formulário de lote no celular | Resolvido | 6 |
| 2 | Alvos de toque abaixo de 24 px | Resolvido | 6 |
| 3 | Topo das telas explicando arquitetura | Resolvido | 4 |
| 4 | Códigos e quantidades quebrando | Resolvido | 2 |
| 5 | Identidade genérica | Resolvido (nova direção) | 1 a 3 |
| 6 | Sem escala tipográfica | Resolvido | 1 |
| 7 | "Carregando…" em página vazia | Resolvido | 5 |
| 8 | Abreviações e plurais artificiais | Resolvido na interface; mensagens do backend ficam | 4 |
| 9 | "Excluir" sumindo sem explicação | Resolvido com nota; "Editar" e "Excluir" seguem em cada linha | 4 |
| 10 | Rastreabilidade em grade de cartões | Resolvido | 2 |
| 11 | Cores fixas fora dos tokens | Resolvido | 7 |
| 12 | Glifos no lugar de ícones | Resolvido | 6 e 7 |
| 13 | Faixa lateral colorida | Resolvido | 2 |
| 14 | Texto abaixo de 12 px e caixa alta | Resolvido | 1 |
| 15 | Botão "Rastrear" largo demais | Resolvido | fechamento |

### Antes e depois por tela

Prints em `docs/polimento-ui/antes/` e `docs/polimento-ui/depois/`, pelo nome da tela (`-computador.jpg` e `-celular.jpg`).

| Tela | Antes | Depois | Nielsen | WCAG |
|---|---|---|---|---|
| Login, criar conta, esqueci a senha (`login`, `criar-conta`, `esqueci-senha`) | Gradiente verde, "AGROINDÚSTRIA" em caixa alta, "Esqueci minha senha" com 21 px de altura. Criar conta e esqueci a senha não abriam pelo endereço. | Verde chapado, os três registros como etiquetas brancas, link com 32 px (44 no celular). As três telas abrem pelo endereço. | 4, 8 | 2.5.8 |
| Painel (`painel`) | Sete superfícies, três cartões de indicador com número verde, texto sobre "indicadores consolidados", "Carregando indicadores…". | Frase da tarefa e "Como funciona"; atenção com etiquetas; filtros como barra; régua de números; gráfico numa cor; esqueleto da régua ao carregar. | 1, 2, 8 | 1.4.1 |
| Recebimentos (`recebimentos`) | Texto sobre "registros operacionais", selos "8d", "Excluir" sumindo sem motivo, códigos quebrando. | Frase da tarefa; selos "vence em 7 dias" e "vencido" sem quebra; nota sobre por que não há "Excluir"; vazio com "Registrar o primeiro recebimento" e "Importar nota fiscal". | 2, 4, 6, 9 | 1.4.1 |
| Importar NF-e (`importar-nfe`) | "← Recebimentos" com 23 px. | Link de voltar com seta em SVG e 32 px (44 no celular). | 4 | 2.5.8, 1.1.1 |
| Lotes de produção (`lotes`) | "Custo MP/un.", mesma mensagem para lista vazia com e sem filtro. | "Custo por unidade"; vazio distingue filtro de primeiro uso, com ação para cada caso; erro com "Tentar de novo". | 2, 9 | |
| Registrar lote (`lote-novo`) | No celular, resumo e botão salvar antes dos campos; duas colunas espremidas em 390 px; opção "Principal" com 20 px. | Campos em uma coluna e "Registrar lote" no fim; opção "Principal" com alvo de 44 px; "+" em SVG. | 7, 8 | 2.5.8 |
| Detalhe do lote (`lote-detalhe`) | Caixas cinza dentro de cartão, "← Lotes de produção" com 21 px, sem título enquanto carregava. | Código do lote como etiqueta grande no título; régua; link de voltar com 32 px; esqueleto e título para leitor de tela ao carregar ou falhar. | 1, 4, 8 | 2.4.6, 2.5.8 |
| Expedições: lista, nova, detalhe (`expedicoes`, `expedicao-nova`, `expedicao-detalhe`) | "← Expedições" com 23 px; detalhe sem título e sem saída em caso de erro. | Etiquetas nos lotes; vazio com "Registrar a primeira expedição"; erro com "Tentar de novo"; links de voltar com 32 px. | 4, 9 | 2.4.6, 2.5.8 |
| Estoque (`estoque`, `estoque-produto`) | Texto longo no topo, selos "8d", "matéria(s)-prima(s)", sombras em todas as caixas. | Frase da tarefa; selos por extenso; plurais corretos; esqueleto por aba. | 2, 6 | |
| Rastreabilidade por lote (`rastreabilidade-lote`) | Grade de cartões iguais, faixa lateral verde, setas "↓", mesmo cliente repetido, botão "Rastrear" do tamanho do campo. | Ficha do lote com etiqueta grande e a cadeia origem, produção e destino; clientes agrupados; botão do tamanho do texto. | 4, 8 | 1.1.1 |
| Recall (`rastreabilidade-recall`) | Caixa laranja de borda grossa, cartões com faixa lateral, "recall" sem explicação. | Etiqueta do lote de origem, régua com o alcance, clientes em linhas com as etiquetas recebidas; recall explicado no "Como funciona". | 2, 8, 10 | |
| Consulta por cliente (`rastreabilidade-cliente`) | Caixa azul de resumo. | Régua com expedições, lotes e datas; etiquetas na tabela. | 4, 8 | |
| Custos (`custos`) | Três cartões de indicador, "Custo de MP", "Custo MP/un.", filtros dentro de cartão. | Régua com "O que este custo inclui" no rodapé; termos por extenso; filtros como barra; de 4 para 2 superfícies. | 2, 8 | |
| Cadastros (`produtos`, `clientes`; fornecedores e matérias-primas iguais) | Texto sobre rastreabilidade no topo, "(s)" nas confirmações. | Frase da tarefa e "Como funciona"; plurais corretos; vazio com "Cadastrar o primeiro…" só para quem pode cadastrar; selo "inativo" em cinza. | 2, 9 | |
| Conta, empresa, usuários, auditoria (`minha-conta`, `empresa`, `usuarios`, `auditoria`) | "Carregando…" em página vazia; sombras em cada linha da auditoria (17). | Esqueleto; frase da tarefa e "Como funciona"; uma superfície plana. | 1, 8 | |

### Medidas automáticas, antes e depois

Somadas nas 48 combinações de tela e tamanho.

| Medida | Antes | Depois |
|---|---|---|
| Violações do axe | 0 | 0 |
| Telas com rolagem lateral | 0 | 0 |
| Alvos interativos abaixo de 24 px | 18 | 2 (campo de arquivo escondido) |
| Tamanhos de fonte diferentes em uso | 17 | 10 (a escala) |
| Elementos com sombra | 175 | 42 (link de pular, fora da tela) |
| Gradientes | 6 | 0 |
| Textos em caixa alta | 6 | 0 |
| Glifos usados como ícone | 22 | 6 (o "×" de multiplicação dentro de frases) |

### Revisão final (finish review)

Feita numa passada só, sem avaliação independente.

**disposition: fix**

- **persistence:** passa. `PRODUCT.md` presente; construção guiada por código, sem rodada de comps; `DESIGN.md` escrito depois desta revisão.
- **fidelity:** sem comp aprovado; o quadro de direções foi referência, não especificação. TIPO: Archivo, uma família, estreita nas tabelas e na etiqueta, como o contrato pede. MATERIAL: a etiqueta é um desenho de traço, sem imitação de relevo ou papel. FUNDO: neutro claro (#f3f4f2), como o contrato pede. Primeira tela confere com o contrato item a item.
- **ceiling:** atingido para o modo de operação, em que o mundo empresta só tipo, cor, densidade e um movimento próprio.
- **material_fixes:**
  1. A direção foi escolhida pelo autor num quadro montado à mão, sem o sorteio automático de conceitos.
  2. Dois registros dos dados de demonstração aparecem nas telas da apresentação e chamam atenção pelo motivo errado: o lote `PGO-20260909-001`, com rendimento de 434% e vencido, e o recebimento `3423423`, de 41.240 unidades de embalagem. Corrigir ou remover antes da banca, decisão do autor (é dado, fora do escopo de interface). **Resolvido em 07/10/2026:** eram registros de teste digitados em 09/09 (polpa de goiaba feita com manga; embalagem a R$ 3.423,00 com procedência "safdaf"). Por decisão do autor, foram excluídos pelo próprio sistema, com registro na auditoria e cópia do banco feita antes. O painel passou a 41 lotes e 60,71% de rendimento, e o estoque de embalagem a 10.413,2 un.
- **keep:** a etiqueta do lote igual em todas as telas e a cadeia da rastreabilidade.

### O que ficou de fora, de propósito

- Mudanças de fluxo (cadastros em janela e lotes em página), desfazer depois de excluir, atalhos e ações em lote: funcionalidade nova, fora do escopo.
- Mensagens de erro que vêm do backend com "(s)": o backend não entra no polimento.
