# Diagnóstico antes do redesign

Feito em 15/10/2026, na branch `redesign-interface`, a partir da tag `antes-redesign`.

## Como foi feito

- Sistema rodando localmente (Laravel na porta 8000, Vite na porta 5173) com o banco de demonstração da Polpa do Vale: 42 lotes, 46 recebimentos, 67 expedições, 6 clientes e 4 produtos.
- Capturas automáticas com Playwright usando o Chrome instalado, em duas larguras: computador (1440 x 900) e celular (390 x 844, toque, densidade 2x).
- 28 telas em cada largura, mais o menu aberto no celular e o formulário de lote com os erros de validação. Arquivos em `antes/desktop/` e `antes/celular/`.
- Em cada tela o script mediu rolagem lateral, erros no console, menor tamanho de fonte e alvos de toque menores que 44 px. Os números estão em `antes/medicoes.json`.

## O que já funciona e deve ser mantido

- Nenhuma tela tem rolagem lateral em 390 px e nenhuma registrou erro no console.
- Menor fonte usada: 12 px, dentro da escala fechada da identidade visual (`docs/identidade-visual.md`).
- A etiqueta do lote, a régua de números, a cadeia de origem, produção e destino e o "Como funciona" dão ao sistema uma linguagem própria e devem continuar.
- Estados de carregamento, vazio e erro já existem nas listas.

## Problemas de usabilidade

1. **Filtros empurram o conteúdo no celular.** Em Lotes, cinco controles (código, produto, de, até, limpar) ocupam a primeira tela inteira e o primeiro lote só aparece no fim dela. No Painel, os números só aparecem depois de rolar mais de uma tela.
2. **Cartões sem hierarquia no celular.** Nas listas, cada campo vira uma linha de rótulo e valor com o mesmo peso. Um lote ocupa cerca de 330 px e cabe pouco mais de um por tela.
3. **Lançar no celular exige três toques.** Registrar recebimento, lote ou expedição, que é o trabalho do operador na produção, pede abrir o menu, ir à lista e tocar no botão. O cabeçalho do celular não mostra em que tela a pessoa está, e o botão Sair fica sempre visível, ao lado do sino.
4. **Alvos de toque pequenos no celular.** As etiquetas de lote que funcionam como link têm menos de 44 px de altura, contra a regra da própria identidade visual. São 15 em Lotes, 15 em Custos e 46 em Rastreabilidade por cliente.
5. **Título de coluna desalinhado do número.** Nas colunas de número, o título fica à esquerda e o valor à direita. Em Custos, "Custo médio por unidade" fica a mais de 250 px do valor, o que atrapalha ler a coluna.
6. **Ações por linha instáveis e arriscadas.** A coluna muda de largura de uma linha para outra (só Editar, ou Editar e Excluir). Excluir fica colado a Editar e Inativar, com o mesmo peso de texto.
7. **Dois links para o mesmo lugar.** Em Lotes e Custos, a etiqueta e o link "Ver detalhe" ou "Ver lote" abrem a mesma ficha. Isso dobra as paradas do teclado: são 31 alvos numa página com 15 lotes.
8. **Número sem unidade.** "Volume produzido 13.341,968" aparece sem kg em Custos (no Painel aparece com kg). "Consumo de matéria-prima 35.355,342" no Painel soma kg com unidades de embalagem.
9. **Período não informado.** No Painel e em Custos, os campos De e Até ficam vazios ("dd/mm/aaaa") e nada diz que os números cobrem todo o histórico.
10. **Âmbar de alerta usado em informação neutra.** "Na agroindústria: 383,677 kg" na ficha do lote e "Ainda na agroindústria" na rastreabilidade usam o mesmo âmbar de "vencido", e o alerta perde força.
11. **Situação indicada só por cor.** No Estoque, a matéria-prima abaixo do mínimo (Acido citrico, 6,836 kg) aparece só com o número em vermelho, sem selo escrito.
12. **Bloco "Precisa de atenção" pesado.** No Painel e no Estoque ele vem antes de tudo e, no celular, três alertas ocupam meia tela. Cada frase mistura selo, etiqueta e texto corrido, e não dá para ler rápido.
13. **Informação repetida na ficha do lote.** A seção "Ficha do lote" repete código, produto, quantidade e fabricação, que já estão no topo. A validade, que decide se o lote pode ser expedido, só aparece no fim da página.
14. **Erro de formulário sem detalhe.** O aviso diz "Verifique os campos destacados abaixo" sem dizer quantos são nem quais. As mensagens seguem o padrão do servidor ("O campo produto é obrigatório.").
15. **Detalhes do formulário de expedição.** O botão Remover aparece ativo mesmo quando só existe uma linha, e o exemplo "NF 004521" dentro do campo parece um valor já preenchido.
16. **Pouca informação por tela no computador.** As linhas de tabela têm de 60 a 70 px, cada página mostra 15 registros e nomes longos de fornecedor quebram em duas linhas. Isso pesa para o gestor, que consulta no escritório.
17. **Menu com dois estilos.** Os itens de Cadastros e de Conta ficam sem ícone e recuados, diferentes dos de cima, num menu com 15 itens fixos.

## Problemas visuais

1. **Cara de painel administrativo padrão.** O menu verde-escuro largo à esquerda, o fundo cinza e as caixas brancas empilhadas, todas com o mesmo peso, seguem o modelo comum de painel. Sem a etiqueta do lote, seria difícil dizer de que sistema é a tela.
2. **Pouca hierarquia tipográfica.** Título, seção e corpo usam a mesma família na mesma largura, e o título da tela (28 px) disputa atenção com os números da régua (36 px).
3. **O alerta pesa mais que os números no Painel.** O bloco âmbar é a área mais forte da tela, maior que os próprios indicadores.
4. **Caixa dentro de caixa no celular.** Os cartões das listas ficam dentro de uma superfície branca, o que a própria identidade visual proíbe.
5. **Gráfico com curva suavizada.** Entre um mês e outro, a linha sugere valores que não existem.
6. **Identidade só no login.** O diagrama dos três registros dá personalidade à tela de entrada, mas essa ideia não aparece de novo dentro do sistema.

## Medições automáticas

| Medição | Computador | Celular |
|---|---|---|
| Telas com rolagem lateral | 0 de 28 | 0 de 28 |
| Telas com erro no console | 0 de 28 | 0 de 28 |
| Menor fonte | 12 px | 12 px |
| Tela mais longa | Auditoria, 3.666 px | Estoque, 9.945 px |
| Telas com alvo de toque abaixo de 44 px | não se aplica (mínimo de 24 px no computador) | 15 de 28 |

## O que não é só visual

Dois pontos dependem de mudar o que a API devolve, e isso fica fora deste redesign sem uma decisão do autor:

- O consumo de matéria-prima do Painel soma kg com unidades de embalagem. Mostrar por unidade exige que a API devolva o total separado.
- As mensagens de validação vêm do servidor. A tela pode resumir melhor os erros, mas o texto de cada mensagem está no backend.
