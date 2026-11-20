# Product


## Platform

web

## Users

Pequenas e médias agroindústrias: polpa de frutas, laticínios, açúcar mascavo. Cada conta é uma agroindústria, e cada pessoa tem o próprio login, com um de três níveis de acesso (exigência de segurança do orientador, implementada em 20/10/2026; matriz completa em `backend/config/permissoes.php`):

- Administrador: o dono ou responsável. Cuida dos usuários e dos dados da empresa e faz tudo o que os outros fazem.
- Gerente: cuida dos cadastros, corrige e exclui registros, vê custos, painel gerencial, relatórios e a auditoria (só consulta).
- Funcionário: registra entradas, lotes e saídas, imprime e lê as etiquetas, consulta e corrige só o que registrou no mesmo dia. Não vê valores em dinheiro e começa pela tela Início.

Quem mais usa tem pouca familiaridade com computador (confirmado em 06/10/2026). O uso se divide igualmente entre o computador do escritório, onde gerentes e proprietários consultam e emitem relatórios, e o celular ou tablet no chão de fábrica, muitas vezes compartilhado, onde o funcionário lança o que acabou de acontecer, quase sempre com pressa (confirmado em 06/10/2026 e em 16/10/2026).

## Product Purpose

Integrar produção, rastreabilidade e custo de matéria-prima numa ferramenta só, sem planilha paralela. Sucesso é conseguir responder em minutos, a qualquer momento, de onde veio e para onde foi cada lote, quanto custou a matéria-prima de cada um e o que está para vencer ou acabar.

É o trabalho de conclusão de curso de Gustavo Ferreira dos Santos (Engenharia de Software, Centro Universitário Campo Real) e é avaliado por uma banca em apresentações com demonstração ao vivo.

## Positioning

Três registros operacionais geram todas as informações gerenciais: o recebimento da matéria-prima, o lote de produção e a expedição. O lote de produção é o fio condutor: é nele que a matéria-prima recebida vira produto, e é por ele que se chega à rastreabilidade, ao custo e aos indicadores. Nenhum valor derivado é gravado. Estoque, custo, indicadores, alertas e rastreabilidade são calculados a cada consulta a partir desses registros, então nunca ficam desatualizados nem pedem lançamento à parte.

Não é um ERP. Não trata venda, preço, margem nem financeiro.

## Operating Context

- O sistema substitui o caderno, a ficha de produção em papel e a planilha solta.
- Matéria-prima chega com nota fiscal, muitas vezes em XML de NF-e, e com o lote do fornecedor na embalagem.
- O lote de produção registra quanto de cada lote de matéria-prima foi consumido e quanto foi produzido.
- O produto acabado sai para clientes (mercados, lanchonetes, sorveterias) com nota fiscal.
- Rotulagem com lote e validade, registro em órgão sanitário (MAPA, SIF, SIE, SIM, VISA) e recall são o contexto regulatório que dá sentido à rastreabilidade.
- Documentos gerados: relatório de rastreabilidade do lote em PDF, resumo da produção do período em PDF, planilhas CSV e etiquetas com QR Code em PDF, para folha A4 de etiquetas adesivas.

## Capabilities and Constraints

Funcionalidades confirmadas: criar conta com dados da empresa, login, esqueci a senha, minha conta, usuários e auditoria; cadastros de produtos, matérias-primas, fornecedores e clientes; recebimentos (manual ou por XML de NF-e); lotes de produção; expedições; conferência de valores fora do padrão no recebimento e no lote, com o total da entrada no formulário; etiquetas com QR Code do recebimento e do lote, impressas em PDF e lidas pela câmera ou pelo código digitado no registro do lote, na expedição e na rastreabilidade; estoque de matéria-prima e de produto acabado; alertas de estoque mínimo e validade; rastreabilidade por lote, por matéria-prima (recall) e por cliente; custo de matéria-prima; painel com seis indicadores, gráficos e exportação, com 10 lugares no comparativo e produtos em destaque escolhidos pelo gerente; central de ajuda com primeiros passos, guias passo a passo, perguntas frequentes e glossário, com busca, que mostra a cada nível só o que ele pode fazer.

Restrições:

- Backend Laravel 13 com API REST; front Vue 3 com Vite, Pinia, Vue Router, Axios e Chart.js. O sistema está em fase final.
- Interface em português do Brasil.
- Textos do sistema sem travessão.
- Os indicadores de produtividade, margem de lucro, giro de estoque e desempenho operacional foram retirados do escopo e não voltam.
- Etiquetas com QR Code decididas em 21/10/2026 e feitas entre 29/10 e 01/11/2026. O QR Code só identifica o registro (marca do sistema, número da empresa e código), sem link, custo, cliente ou quantidade, e não cria registro novo. A câmera exige conexão segura (HTTPS). Impressora térmica e página pública para o consumidor ficaram fora.
- Conferência de valores sugerida pelo orientador e feita em 19/11/2026. O sistema pergunta só quando a quantidade, o preço ou a validade do recebimento, ou o rendimento do lote, fogem muito do histórico da própria empresa, e diz o motivo. A pergunta aparece dentro do formulário, sem janela sobre janela, e a confirmação fica na auditoria. Os fatores ficam em `config/conferencia.php`.
- Produtos em destaque sugeridos pelo orientador e feitos em 20/11/2026. O comparativo do painel tem 10 lugares: primeiro os produtos marcados com "Destacar no painel" (no máximo 10 por empresa), depois os mais expedidos, e o resto somado numa linha, nunca numa barra. "Mais expedidos", e não "mais vendidos", porque o sistema não registra preço de venda. Os números 10 e 90 (dias do que saiu) ficam em `config/painel.php`.
- Central de ajuda decidida em 22/10/2026 e feita entre 02/11 e 11/11/2026. O conteúdo é fixo, escrito no front-end, sem rota na API, editor ou vídeo. Cada nível vê só o que pode fazer, pela mesma matriz de permissões do menu. A ajuda só ensina o que o sistema faz: a impressora térmica e o leitor de mão entram quando forem feitos.

## Brand Commitments

- Nome atual: "Gestão da Produção". É provisório; o nome final e o logo ainda serão escolhidos pelo autor.
- Existe um símbolo próprio (componente `SimboloMarca`), usado no cabeçalho e na tela de login.
- Verde é a cor da marca, por decisão do autor em 06/10/2026, os mesmos tons da versão anterior (`#123F24` e `#1F6B3B`). Ele combina com a ideia do produto, mas não deve tingir tudo: fica com o casco da interface, a ação principal e a seleção.
- Voz: direta, simples, explicando o que aconteceu e o que fazer, sem jargão técnico.
- Tom: confiável e próximo da realidade do campo e da pequena indústria. Nada de cara de startup genérica (pedido do autor em 16/10/2026).
- Frase de marca: ainda não existe. Qualquer proposta precisa ser validada pelo autor antes de entrar no sistema.

## Evidence on Hand

- Banco de demonstração com a agroindústria fictícia "Polpa do Vale Agroindústria Ltda": 42 lotes de abril a setembro de 2026, 4 produtos, 6 clientes e 66 expedições (`backup/banco-apresentacao.sql`).
- Nota fiscal fictícia para demonstrar a importação: `backup/nfe-exemplo-demonstracao.xml`.
- Não há clientes reais, depoimentos, números de uso nem certificações. Nada disso pode ser inventado.

## Product Principles

1. Registrar uma vez, derivar o resto. Nenhuma tela pede para digitar o que o sistema já pode calcular.
2. Cada número mostra de onde veio. Indicador, saldo e custo levam ao registro que os originou.
3. A pergunta do dia a dia vem antes da completude. Cada tela responde primeiro o que o usuário precisa saber agora.
4. Funcionar igual no escritório e na produção, para quem tem pouca prática com computador.

## Accessibility & Inclusion

- Meta WCAG 2.1 AA: contraste, foco visível, navegação por teclado e leitor de tela.
- Situação nunca indicada só por cor.
- Pouca familiaridade com computador: textos simples, poucas decisões por tela, mensagens de erro que dizem como corrigir.
- Telas pequenas e toque têm o mesmo peso que o computador.
