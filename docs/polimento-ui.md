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

Pendente de escolha do autor.

## Lotes de aplicação

Nenhum ainda.
