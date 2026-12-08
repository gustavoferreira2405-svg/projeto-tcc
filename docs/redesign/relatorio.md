# Relatório do redesign de interface

Feito em 15/10/2026 na branch `redesign-interface`, a partir da tag `antes-redesign`. Direção escolhida pelo autor: **A, Ficha de produção**. Só a camada visual foi alterada (componentes Vue, CSS e textos de tela); regras de negócio, rotas, banco de dados e API ficaram como estavam.

Material de apoio nesta pasta:

- `diagnostico.md`: os 17 problemas de usabilidade e os 6 visuais encontrados antes.
- `direcoes-visuais.html`: as duas direções propostas (A e B).
- `comparativo.html`: antes e depois de cada tela, no computador e no celular.
- `antes/` e `depois/`: capturas e medições automáticas (`medicoes.json`).

## Ferramentas usadas em cada etapa

| Etapa | Ferramenta | Uso |
|---|---|---|
| 1. Ponto de partida | Git | Tag `antes-redesign` e branch `redesign-interface`. |
| 2. Diagnóstico | Playwright | Chrome instalado: 28 telas em duas larguras, medições de rolagem lateral, erros, fontes e alvos de toque. |
| 3. Direção visual | HTML e CSS (`direcoes-visuais.html`) | Duas direções de cor, tipo e layout desenhadas em página, comparadas com o visual de painel genérico, com temas próprios a partir do verde da marca, que já era decisão do autor. |
| 4. Implementação | Playwright para conferir cada tela | Tokens, componentes novos e ajuste tela por tela, com fotos de conferência após cada mudança. |
| 5. Verificação | Playwright | 39 verificações de fluxo e de teclado, capturas de depois e medições. |


## O que mudou

**Base, para todas as telas.** A área de trabalho virou uma folha branca única; as seções se separam por um traço de tinta de 2 px com o título logo abaixo, em vez de caixas brancas empilhadas sobre fundo cinza. Títulos e números grandes usam a Archivo larga (118%), e tabelas e etiqueta continuam na estreita (88%); o arquivo de fonte é o mesmo, só a faixa de largura foi liberada. A borda dos campos passou a ter contraste de 3,4:1. Os selos de estado ganharam ícone (triângulo para atenção, círculo com x para erro), e "vencido" passou a ser vermelho.

**Menu.** Botão Lançar no topo do menu, com os três registros em ordem; grupos Consultar, Registros e Cadastros, todos com ícone; conta e Sair no menu do usuário; item atual marcado também nas telas internas. No celular: topo com a empresa e o sino, e barra fixa embaixo com Painel, Lotes, Lançar, Estoque e Mais.

**Componentes novos.** `BarraFiltros` (filtros recolhíveis no celular, com a contagem dos ligados), `MenuLancar`, `MenuUsuario`, `MenuAcoes` (ações de risco longe de Editar) e `ResumoErros` (diz quantos campos faltam e leva a cada um).

**Por tela.** O detalhe com as imagens está em `comparativo.html`. Em resumo:

- **Painel:** números primeiro, período escrito ("Todo o histórico, de abril a setembro de 2026"), alertas em lista curta, Exportar no cabeçalho, gráfico sem curva suavizada.
- **Lotes:** filtros recolhíveis, contagem e período, um link por linha, cartões em três colunas no celular. **Ficha do lote:** fatos no topo com a validade e o aviso de prazo; sai a seção repetida. **Registrar lote:** resumo de erros.
- **Recebimentos:** filtros, contagem, Mais ações com o motivo quando a entrega não pode ser excluída, exemplo de nota fora do campo, resumo de erros. **Importar nota:** resumo de erros.
- **Expedições:** nota fiscal como link, etiquetas levando à ficha, Remover desativado com uma linha, resumo de erros também na conferência local.
- **Estoque:** selo escrito em "abaixo do mínimo", sem o bloco âmbar, vencidos em vermelho.
- **Rastreabilidade:** resultado abre com "Percurso do lote" e o PDF, procedência sem repetir o fornecedor, unidade no produto envolvido do recall, tabelas no padrão.
- **Custos:** período escrito, unidade no volume, sem o link repetido.
- **Cadastros, usuários e auditoria:** busca explicada no rótulo, contagem, Mais ações, auditoria em linhas em vez de caixas.
- **Acesso:** nome do sistema na letra larga, requisitos de senha com ícone.

## Problemas do diagnóstico

| N.º | Problema | Situação |
|---|---|---|
| 1 | Filtros empurram o conteúdo no celular | Resolvido. A lista aparece na primeira tela. |
| 2 | Cartões sem hierarquia no celular | Resolvido. Lista de lotes no celular: de 5.762 para 3.061 px. |
| 3 | Lançar exige três toques; Sair sempre visível | Resolvido. Dois toques pela barra; Sair foi para Mais. |
| 4 | Alvos de toque pequenos | Resolvido. No celular, de 115 para 6; os 6 são links dentro de frases, o campo de arquivo escondido dentro da área de soltar e o botão de opção dentro de um rótulo de 44 px. |
| 5 | Título de coluna desalinhado | Resolvido. Era uma regra de CSS que anulava o alinhamento. |
| 6 | Ações por linha instáveis e arriscadas | Resolvido com o menu Mais ações. |
| 7 | Dois links para o mesmo lugar | Resolvido em Lotes, Custos e Expedições. |
| 8 | Número sem unidade | Parcial. Volume em Custos e produto envolvido no recall ganharam unidade. O consumo de matéria-prima do Painel soma kg com unidades de embalagem e ganhou só uma nota explicando a soma. |
| 9 | Período não informado | Resolvido no Painel, em Custos e nas listas. |
| 10 | Âmbar em informação neutra | Resolvido. |
| 11 | Situação só por cor | Resolvido. |
| 12 | Bloco "Precisa de atenção" pesado | Resolvido. |
| 13 | Ficha do lote repetida, validade no fim | Resolvido. |
| 14 | Erro de formulário sem detalhe | Parcial. O resumo diz quantos e quais campos e leva a cada um; o texto de cada mensagem continua vindo do servidor. |
| 15 | Detalhes do formulário de expedição | Resolvido. |
| 16 | Pouca informação por tela no computador | Parcial. Linhas de 46 px (eram de 60 a 70); a quantidade por página vem da API e não mudou. |
| 17 | Menu com dois estilos | Resolvido. |
| V1 a V5 | Cara de painel padrão, hierarquia fraca, alerta mais forte que os números, caixa dentro de caixa, curva suavizada | Resolvidos. |
| V6 | Identidade só no login | Parcial. O Lançar traz os três registros numerados para dentro do sistema; o diagrama do login continua só no login. |

## Verificação

- Compilação do frontend sem erros.
- Testes automáticos do backend: 297 de 297 passaram, com 1.079 verificações (nenhum arquivo do backend foi alterado).
- Verificação no navegador: 39 de 39 passaram, sem erro no console. Inclui login, foco por teclado (Pular para o conteúdo, Lançar, Mais ações, menu do usuário, Esc), filtros, paginação, etiqueta levando à ficha, rastreio e recall, abas do estoque, Exportar, resumo de erros levando ao campo, todas as telas com título, menu e barra do celular, e nenhuma rolagem lateral em 390 px.
- Contraste: as 16 combinações principais passam no nível AA (texto 4,5:1, componentes 3:1).
- Medições das 28 telas: rolagem lateral 0 antes e depois; erros no console 0 antes e depois; altura somada no celular de 92.132 para 77.522 px (16% menos rolagem).

A verificação encontrou um defeito do próprio redesign, já corrigido: quando o Lançar abria o recebimento, a troca de tela tirava o foco da janela recém-aberta, e o Esc deixava de fechá-la. Agora o foco só vai para o conteúdo quando não há janela aberta.

## Pendências

- **Consumo de matéria-prima sem unidade no Painel.** Precisa que a API devolva o total separado por unidade.
- **Texto das mensagens de validação.** Está no backend.
- **Data padrão dos formulários.** Os formulários de lote e de recebimento sugerem a data pelo horário de Greenwich: depois das 21 h, aparece a data de amanhã e o servidor recusa. É um ajuste pequeno de lógica de tela, fora do escopo visual; fica para decisão do autor.
- **Gravação de ponta a ponta.** Registrar recebimento, lote e expedição de verdade não foi testado no navegador, para não criar dados no banco de demonstração. O código de envio dos formulários não foi alterado.
- **Título da aba do navegador.** Ainda usa ponto médio ("Lotes de produção · Gestão da Produção"); o texto fica no arquivo de rotas, que não foi tocado.
- **Relatórios em PDF.** São gerados pelo backend e não fizeram parte do redesign.

## Como voltar

A `main` não foi alterada. Para voltar ao estado anterior:

```bash
git switch main
```

A tag `antes-redesign` marca o mesmo ponto. Se o redesign for aprovado, ele entra na `main` com `git switch main` seguido de `git merge redesign-interface`.
