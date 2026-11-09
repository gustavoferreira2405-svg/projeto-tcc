# Diagnóstico: etiquetas em impressora térmica (Argox e BarTender)

Nada do sistema foi alterado: este documento descreve o que existe, mede e propõe um plano, que só começa com o seu ok.

- **Data:** 09/11/2026.
- **Ramo:** `feat/central-de-ajuda`. O código do sistema é o mesmo do commit `72edf42`: depois dele só mudou `docs/estudo-tecnico/` (`git diff --stat 72edf42..HEAD -- backend frontend` não lista nada).
- **Testes das etiquetas hoje:** 47 testes e 345 verificações no servidor (`EtiquetasEmPdfTest`, `LeituraDeEtiquetaTest`, `ConteudoDaEtiquetaTest`, `QuebraDeLinhasTest`) e 54 na tela (`etiquetas.spec.js`, `LerEtiqueta.spec.js`, `ImprimirEtiquetas.spec.js`, `LeituraNasTelas.spec.js`). Todos passaram nesta data.
- **Limite desta análise:** a Argox e o BarTender não foram usados. O que depende deles vem da documentação oficial (seção 7) ou está marcado como **não verificado**, com o modo de verificar.

## Resumo

1. Hoje as etiquetas saem só em PDF para a folha A4 de 21 etiquetas, com o QR num PNG de 25 mm feito para impressora comum.
2. Numa térmica de 203 dpi, esse QR tem 6,06 pontos por módulo: sai com módulos de 6 e de 7 pontos misturados e, se o driver suavizar a imagem, com bordas cinzentas.
3. O dompdf do projeto aceita SVG e desenha o QR como vetor. Com 4 pontos por módulo (0,5 mm), a simulação a 203 dpi não teve nenhum cinza, e todos os módulos saíram com 4 pontos.
4. A grade e a distribuição já são genéricas. O que prende ao A4 é o papel fixo no gerador, as posições em milímetros da view e as medidas do texto.
5. Em 50 × 30 mm, a etiqueta do lote cabe com 7,6 mm de folga. A do recebimento só cabe numa versão enxuta: do jeito de hoje, passa 4,1 mm da borda.
6. O texto exato do QR não sai em lugar nenhum fora da imagem. Falta expô-lo para copiar (UltraLite) e para exportar (CSV para o BarTender).
7. O BarTender lê texto delimitado com qualquer separador de um caractere, nomes na primeira linha e cópias tiradas de um campo. A UltraLite não imprime dados de arquivos de texto.
8. O leitor 2D no modo teclado funciona, mas com o leitor configurado em inglês e o Windows em ABNT o ":" chega como "Ç", e a leitura é recusada. Aceitar a troca não muda nenhum dos 26 exemplos atuais.
9. O plano tem 7 etapas. Nenhuma muda o formato `GPROD1`, põe custo ou quantidade em alguma saída ou tira do BarTender o rótulo do produto.
10. Pela página oficial, o OS-214plus fala PPLA e PPLB, não PPLZ. Por isso, comandos de impressora (ZPL ou PPLB) ficam para o futuro, só com um ponto de extensão.

## 1. Como está hoje

### Servidor

| Peça | Onde | O que faz |
|---|---|---|
| Modelo da folha | `backend/config/etiquetas.php:7-18` | Um modelo só: A4 de 210 × 297 mm, 3 colunas e 7 linhas, etiqueta de 63,5 × 38,1 mm, margens e espaços |
| Ajuste fino | `backend/config/etiquetas.php:20-24` | `ETIQUETAS_AJUSTE_X_MM`, `ETIQUETAS_AJUSTE_Y_MM` e `ETIQUETAS_CONTORNO`, do `.env` |
| Medidas do texto | `backend/app/Services/EtiquetaService.php:19-23` | Coluna de texto de 31,5 mm, nome em 8 pt, campos em 7 pt |
| Grade e distribuição | `EtiquetaService.php:31-78` | Posições em milímetros a partir de colunas, linhas, margens e espaços. As cópias seguem a ordem pedida, a partir da posição de início |
| Dados de cada etiqueta | `EtiquetaService.php:81-114` | Recebimento: matéria-prima, fornecedor, lote do fornecedor, data e validade. Lote: produto, fabricação e validade. Nada de custo nem quantidade |
| Imagem do QR | `EtiquetaService.php:116-129` | PNG em base64, nível Q, escala 6, margem de 4 módulos |
| PDF | `EtiquetaService.php:132-168` | Monta a view, sobe a memória para 256 MB e o tempo para 120 s só durante o PDF |
| Conteúdo do QR | `backend/app/Support/ConteudoDaEtiqueta.php:21-24` | `montar`: `GPROD1:{empresa}:{código}` |
| Leitura do conteúdo | `ConteudoDaEtiqueta.php:27-41` | `interpretar`: tira espaços e traços, põe em maiúsculas e confere o padrão. Aceita o código sozinho |
| Quebra do texto | `backend/app/Support/QuebraDeLinhas.php:18-43` | Quebra por palavras e por letras com a métrica da DejaVu Sans do dompdf, com reticências no fim |
| Rotas | `backend/routes/api.php:66-74` | `GET leitura` (60 por minuto, `etiquetas-leitura`); `GET folha`, `POST recebimentos` e `POST lotes` (20 por minuto, `etiquetas-impressao`) |
| Controller | `backend/app/Http/Controllers/Api/EtiquetaController.php:31-45` | `folha` manda à tela o modelo da folha |
| | `EtiquetaController.php:47-105` | PDFs de recebimentos e lotes, com a policy `imprimirEtiqueta` em cada registro (`:56`, `:86`) |
| | `EtiquetaController.php:107-212` | Leitura, com os motivos de recusa |
| | `EtiquetaController.php:229-236` | PDF como anexo, com `Cache-Control: no-store` |
| Pedido de impressão | `backend/app/Http/Requests/ImprimirEtiquetasRequest.php:12`, `:31-37`, `:66-69` | Até 420 etiquetas; `inicio` de 1 a 21 (`:36`), 1 quando vazio |
| Pedido de leitura | `backend/app/Http/Requests/LerEtiquetaRequest.php:27-31` | Conteúdo até 200 caracteres, uso, data e registro em edição |
| View do PDF | `backend/resources/views/pdf/etiquetas.blade.php:32-36` | QR com 25 mm |
| | `etiquetas.blade.php:38-46` | Código em 7 pt, numa caixa de 28 mm embaixo do QR |
| | `etiquetas.blade.php:87-89` | Posições fixas dentro da etiqueta: QR em +2,5 e +3,6 mm, código em +1 e +29,2 mm, texto em +30 e +2 mm |
| Gerador de PDF | `backend/app/Support/GeradorDePdf.php:18` | Papel A4 retrato, fixo para todos os PDFs |
| Permissões | `backend/config/permissoes.php:43-46`; `backend/app/Providers/AppServiceProvider.php:24-25` | `etiquetas.imprimir` e `etiquetas.ler` para os três níveis; Gates `imprimir-etiquetas` e `ler-etiquetas` |
| Policies | `backend/app/Policies/RecebimentoPolicy.php:39-42`, `LotePolicy.php:39-42` | Imprime quem tem a permissão e pode ver o registro |
| Ação na linha | `backend/app/Http/Resources/Concerns/InformaAcoes.php:18` | Campo `acoes.etiqueta` |
| CSV existente | `backend/app/Support/PlanilhaCsv.php:9-11`, `:17-37`, `:61-64` | UTF-8 com BOM, ponto e vírgula, e apóstrofo antes de célula que começa com `=`, `+`, `-`, `@`, tabulação ou retorno |

### Tela

| Peça | Onde | O que faz |
|---|---|---|
| Diálogo de impressão | `frontend/src/components/etiquetas/ImprimirEtiquetas.vue:24`, `:74-85` | Começa sempre na etiqueta 1 e volta para 1 a cada abertura |
| | `ImprimirEtiquetas.vue:37-38`, `:50-54` | Total, número de folhas e estado de cada posição |
| | `ImprimirEtiquetas.vue:161-205` | Grade "Começar na etiqueta", resumo e o aviso "tamanho real (100%)" |
| Cliente da API | `frontend/src/api/etiquetas.js:3-12` | Guarda o modelo da folha e pede o PDF |
| Diálogo de leitura | `frontend/src/components/etiquetas/LerEtiqueta.vue:85-101` | Confere na tela antes do servidor: formato, empresa e data |
| | `LerEtiqueta.vue:198-204` | Botão "Ligar a câmera" |
| | `LerEtiqueta.vue:212-233` | Campo "Ou digite o código", dentro de um formulário que envia com Enter, até 200 caracteres |
| Câmera | `frontend/src/components/etiquetas/CameraDeLeitura.vue:5-7`, `:15-16` | Leitor em WebAssembly servido pelo sistema; só QR Code; câmera traseira |
| Regra da leitura na tela | `frontend/src/etiquetas.js:8-24` | Espelho do `interpretar` do servidor |
| Foco ao abrir | `frontend/src/components/ui/ModalDialogo.vue:23-26` | Foca o primeiro campo ou botão do diálogo, fora o de fechar |

### Testes e documentação

- **Servidor:** `EtiquetasEmPdfTest` (20 testes, da linha 108 à 459), `LeituraDeEtiquetaTest`, `ConteudoDaEtiquetaTest` e `QuebraDeLinhasTest`. O teste `test_o_texto_mais_longo_cabe_na_altura_da_etiqueta` (`:230`) mede o texto no próprio dompdf; os de custo são `test_texto_da_etiqueta_do_recebimento_sem_custo_nem_quantidade` (`:167`) e `test_texto_da_etiqueta_do_lote_sem_quantidade` (`:196`). Os limites por minuto estão em `LimitesPorMinutoTest.php:26-27`.
- **Exemplos compartilhados:** `backend/tests/Fixtures/etiquetas.json`, com 26 casos de leitura, lido por `ConteudoDaEtiquetaTest` e por `frontend/tests/etiquetas.spec.js`.
- **Ponta a ponta:** `docs/etiquetas-qrcode/README.md`, com `leitura_ponta_a_ponta.py` (15 conferências) e `impressao_ponta_a_ponta.py` (12), e as capturas.
- **Estudo técnico:** `docs/estudo-tecnico/14-etiquetas-e-qrcode.md:14` põe a impressora térmica em "Não faz", e `:193` a registra como trabalho futuro.

## 2. O que as fontes oficiais confirmam e o que corrigem no pedido

| Afirmação do pedido | O que a fonte diz | Situação |
|---|---|---|
| 203 dpi, 8 pontos por mm | "203 dpi (8 dots/mm)" na página do OS-214plus | Confirmado |
| Largura de impressão até 105 mm | Até 4,16" (105 mm); mídia de 25,4 a 110 mm; comprimento até 1.092 mm | Confirmado |
| PPLA, PPLB e PPLZ, compatível com ZPL | A página do OS-214plus lista só PPLA e PPLB. PPLZ aparece no texto do SDK, não no da impressora | **Corrige.** A mesma página marca o modelo como descontinuado, com o OS-214 Pro como sucessor. Não conferi as linguagens do Pro |
| QR Code no firmware | QR Code na lista de códigos 2D, em PPLA e em PPLB | Confirmado |
| Driver da Seagull | A Seagull publica "Drivers by Seagull" para modelos Argox, como o OS-2140D PPLB. A página da Argox lista o pacote "Argox_12.5.0" sem citar a Seagull, e o driver de XP com nome Seagull | Em parte. Não achei página da Seagull só do OS-214plus: o endereço leva ao índice da Argox |
| A UltraLite vem com a impressora | "Available from printer manufacturers only". A página da Argox lista "BarTender UL 10.1" e um guia de formulários da UL | Confirmado |
| A UltraLite não lê texto nem Excel | A página de upgrade diz que ela não inclui imprimir dados de planilhas, arquivos de texto, bancos de dados e ERP | Confirmado |
| Isso é da Professional | A página de upgrade cita Starter, Professional, Automation e Enterprise como caminhos. A tabela de comparação não deixou ler a marca de cada edição | **Não verificado.** Verificar na tabela de comparação, no navegador, ou com a revenda |
| Linha de comando e Integration Builder só na Automation | Nenhuma página lida usa esses termos. A comparação põe "integrações flexíveis" (REST, File Drop) na Automation e na Enterprise | **Não verificado** |
| Modo de demonstração troca um caractere | Depois de 30 dias de teste, um caractere de cada código de barras ou texto impresso é trocado ("ABCD" sai "ABXD") | Confirmado na ajuda da versão 10.1 |
| Todos os códigos, inclusive QR, e formulários na UltraLite | Não está nas páginas da Seagull que li | **Não verificado.** Indício: o guia de formulários da UL na página da Argox |

## 3. Critérios de prontidão

| # | Critério | Situação | Evidência | O que falta | Tamanho |
|---|---|---|---|---|---|
| 1 | Conteúdo do QR | Atende em parte | Monta num lugar só (`ConteudoDaEtiqueta.php:21-24`), mas sai só como PNG (`EtiquetaService.php:85`, `:106`, `:116-129`) | Expor `conteudo_qr` como texto nos dados, no JSON e no CSV | Pequena |
| 2 | Modelos de etiqueta | Atende em parte | Grade genérica (`EtiquetaService.php:31-78`); papel A4 fixo (`GeradorDePdf.php:18`); posições fixas (`etiquetas.blade.php:87-89`) | Catálogo de modelos com papel, colunas, espaço, orientação e leiaute | Grande |
| 3 | QR em 203 dpi | Não atende na térmica | 6,06 pontos por módulo; 31 módulos de 6 e 2 de 7 (seção 3.3) | QR vetorial com módulo de pontos inteiros, por modelo | Média |
| 4 | Texto em etiqueta menor | Atende em parte | `QuebraDeLinhas` é genérico; em 50 × 30 mm o lote cabe e o recebimento de hoje passa 4,07 mm (seção 3.4) | Leiaute compacto, com o código no topo da coluna | Média |
| 5 | Diálogo de impressão | Não atende no rolo | Grade e contagem de folhas fixas (`ImprimirEtiquetas.vue:38`, `:161-203`) | Escolha do modelo, grade só na folha, texto do QR para copiar | Média |
| 6 | Exportação para o BarTender | Não atende | Não há rota nem botão; `PlanilhaCsv` pode ser reaproveitado | CSV por tipo, colunas definidas, guia do BarTender | Pequena a média |
| 7 | Leitura com leitor 2D | Atende em parte | Enter envia (`LerEtiqueta.vue:212`); o foco cai em "Ligar a câmera"; ":" vira "Ç" e é recusado (seção 3.7) | Aceitar `Ç`, `ç` e `?` como ":" e focar o campo no computador | Pequena |
| 8 | Rotas e permissões | Atende em parte | Matriz, Gates, policies e limites com prefixo já existem para etiquetas | Rotas do CSV e dos modelos, linha na matriz de permissões, testes de matriz e de limite | Pequena |
| 9 | Configuração | Atende em parte | Um modelo no `config`, ajuste fino pelo `.env` | Catálogo no `config`, escolha na tela lembrada no aparelho | Pequena |
| 10 | Ponto de extensão | Não atende | Dados e imagem juntos (`qr` em `EtiquetaService.php:85`, `:106`) | Separar os dados da etiqueta das saídas (PDF de folha, PDF de rolo, CSV) | Média |
| 11 | Evidências sem demonstração | Não atende na térmica | Existem só para o A4 (`docs/etiquetas-qrcode/`) | PDFs e CSV de exemplo, teste de pontos por módulo, guia, figuras | Média |
| 12 | Documentação | A atualizar | Seção 3.12 | Trechos listados | Média |

### 3.1 Conteúdo do QR

- **Um lugar só para montar:** `ConteudoDaEtiqueta::montar` (`ConteudoDaEtiqueta.php:21-24`), chamado só em `EtiquetaService.php:85` e `:106`.
- **Duas cópias da regra de leitura,** uma em cada lado (`ConteudoDaEtiqueta.php:27-41` e `frontend/src/etiquetas.js:8-24`), presas pelos mesmos 26 exemplos de `etiquetas.json`.
- **Saída só como imagem:** os dados da etiqueta guardam o PNG no campo `qr`, e nenhuma resposta da API traz o texto. Para mostrar o texto, a tela teria de repetir a regra do `montar`, o que criaria uma terceira cópia.
- **Proposta:** os dados da etiqueta ganham `conteudo_qr`, em texto, e a imagem passa a ser feita só na saída de PDF. O texto vai para o JSON de recebimentos e lotes, ao lado de `codigo` (`backend/app/Http/Resources/RecebimentoResource.php:26`), e para o CSV. Não é dado sensível: são a marca, o número da empresa e o código, como na decisão do QR só com a identificação (ADR 11 do estudo).

### 3.2 Modelos de etiqueta

O que já é genérico: `grade` e `distribuir` leem colunas, linhas, margens e espaços do `config` (`EtiquetaService.php:31-78`). Um rolo de uma coluna é uma "folha" de 1 × 1; um rolo de duas colunas é uma "folha" de 2 × 1.

O que assume o A4:

| Onde | O que está fixo |
|---|---|
| `config/etiquetas.php:7-18` | Um modelo só, na chave `folha` |
| `GeradorDePdf.php:18` | Papel A4 retrato para todo PDF |
| `etiquetas.blade.php:32-46`, `:87-89` | QR de 25 mm, código numa caixa de 28 mm e posições internas em milímetros |
| `EtiquetaService.php:19-23` | Coluna de texto de 31,5 mm e corpos de 8 e 7 pt |
| `ImprimirEtiquetasRequest.php:36`, `:96-98` | Início de 1 a 21 e mensagens que falam em folha |
| `EtiquetaController.php:31-45` | A rota `folha` manda só a grade A4 |
| `ImprimirEtiquetas.vue:38`, `:161-205` | Grade, contagem de folhas e aviso de impressão |

Para o rolo:

- **Uma etiqueta por página:** papel do tamanho da etiqueta (`setPaper([0, 0, largura, altura])` em pontos), 1 coluna, 1 linha, margens zero. O espaço entre etiquetas fica com a impressora, pelo sensor de espaço, e não entra no PDF (configuração do driver: **não verificado**).
- **Duas colunas:** a página é a fileira inteira (por exemplo, 2 × 50 mm mais o espaço entre colunas), com 2 etiquetas por página. Numa quantidade ímpar, a última fileira sai com uma etiqueta em branco.
- **Orientação:** sai do próprio tamanho do papel. O guia precisa dizer como o driver deve estar, para não girar a página (**não verificado**).
- **Tamanhos iniciais:** 40 × 25, 50 × 30, 60 × 40 e 100 × 50 mm, todos com 1 coluna, e o de 2 colunas quando você disser qual é o rolo.

### 3.3 QR em 203 dpi

**Hoje.** Para empresa até o número 9999, o QR tem a versão 2: 25 módulos mais 4 de margem de cada lado, 33 no total. O PNG tem 198 px, 6 por módulo. A partir de 5 dígitos, a versão é a 3, com 37 módulos.

| Resolução | Pontos por módulo (QR de 25 mm) | Módulos ao arredondar as bordas |
|---|---|---|
| 203,2 dpi (8 por mm) | 6,06 | 31 de 6 pontos e 2 de 7 |
| 300 dpi | 8,95 | 31 de 9 e 2 de 8 |
| 600 dpi (laser comum) | 17,90 | 30 de 18 e 3 de 17 |

O módulo tem 25 ÷ 33 = 0,7576 mm. Na Argox, os 198 px viram 200 pontos, e o driver precisa reamostrar a imagem. A simulação, com 1 pixel por ponto e posição inteira, mostrou dois casos:

- **Imagem suavizada:** 15,8% dos pixels do símbolo ficaram cinzentos. As corridas de um módulo saíram com 6 pontos (1.133), 7 (83), 5 (6) e 1 (1).
- **Vizinho mais próximo:** nenhum cinza, mas com módulos de 6 pontos (1.182) e de 7 (48).

Nos dois casos o leitor da biblioteca leu o conteúdo. A cabeça térmica, porém, só liga ou desliga cada ponto: o cinza vira preto ou branco pelo critério do driver, e a borda anda até 1 ponto (0,125 mm). Como o driver da Seagull faz isso: **não verificado**.

**Proposta: módulo com número inteiro de pontos, declarado em cada modelo.**

| Impressora | Pontos por módulo | Módulo | QR com a margem (versão 2) | O mesmo módulo na outra resolução |
|---|---|---|---|---|
| 203,2 dpi | 3 | 0,375 mm | 12,375 mm | 4,43 pontos a 300 dpi |
| 203,2 dpi | 4 | 0,500 mm | 16,500 mm | 5,91 pontos a 300 dpi |
| 203,2 dpi | 5 | 0,625 mm | 20,625 mm | 7,38 pontos a 300 dpi |
| 300 dpi | 5 | 0,423 mm | 13,970 mm | 3,39 pontos a 203,2 dpi |
| 300 dpi | 6 | 0,508 mm | 16,764 mm | 4,06 pontos a 203,2 dpi |

Nenhum tamanho dessa faixa dá número inteiro nas duas resoluções, então o modelo precisa dizer o dpi da impressora. Recomendo 4 pontos (0,5 mm) em 203 dpi como padrão. 3 pontos (0,375 mm) só na etiqueta de 40 × 25 mm, e depois de testar a leitura no celular, porque hoje só módulos de 0,76 mm foram testados (**não verificado** com 0,375 mm). A posição do QR deve ser um múltiplo de 0,125 mm, para as bordas caírem entre pontos.

**Teste de fato (PDF de 50 × 30 mm gerado com o dompdf do projeto):**

- **O dompdf aceita SVG:** o README do pacote anuncia "Basic SVG support" (`vendor/dompdf/dompdf/README.md:34`) e indica o SVG por data URI no `<img>` (`:209-212`). O cache de imagens aceita o tipo `svg` (`vendor/dompdf/dompdf/src/Image/Cache.php:133`, `:142`).
- **QR em SVG** (`QRMarkupSVG` do chillerlan, `viewBox="0 0 33 33"`), numa caixa de 16,5 mm: o PDF ficou com 0 imagens e 326 quadrados desenhados. A matriz de transformação `1.417 0 0 1.417` dá 1 módulo = 1,417 pt = 0,4999 mm = 3,999 pontos a 203,2 dpi. É vetor de verdade.
- **PNG no tamanho exato** (4 px por módulo, 132 px), em 16,5 mm: o PDF ficou com 1 imagem de 132 px em 46,772 pt, que dá 1 pixel por ponto.
- **Simulação a 1 pixel por ponto:** nos dois casos, nenhum cinza, as 804 corridas de um módulo com 4 pontos, e leitura certa.

**Custo do SVG**, medido com 420 etiquetas em A4, cada uma com um QR diferente:

| Formato | Tempo | Pico de memória | Tamanho do PDF |
|---|---|---|---|
| PNG (como hoje) | 7,6 s | 24 MB | 511 KB |
| SVG | 17,9 s | 90 MB | 4.025 KB |

As duas medições ficam dentro dos 120 s e 256 MB que o serviço garante (`EtiquetaService.php:25-27`). Mesmo assim, a proposta é usar o SVG só no rolo e manter o PNG na folha A4, impressa em laser. Na etapa, vale medir uma otimização: juntar módulos vizinhos de uma linha num retângulo só, para reduzir os caminhos. O PNG no tamanho exato é a alternativa barata: sai igual na simulação, mas depende de o driver não reamostrar a imagem (**não verificado**).

### 3.4 Texto em etiqueta menor

`QuebraDeLinhas::quebrar` recebe corpo, largura e número de linhas (`QuebraDeLinhas.php:18`) e funciona em qualquer largura. O que não serve no rolo são as medidas fixas (`EtiquetaService.php:19-23`) e a lista de campos do recebimento (`:86-97`). Medi no dompdf, pelo método do teste `test_o_texto_mais_longo_cabe_na_altura_da_etiqueta`, com o nome mais longo do teste ("MARACUJÁ AZEDO SELECIONADO DA COOPERATIVA AGROPECUÁRIA DO VALE DO SÃO FRANCISCO") e o fornecedor mais longo da base (37 caracteres). A folga é até 1 mm da borda de baixo.

| Modelo | Recebimento como hoje | Recebimento enxuto | Lote: código, produto, fabricação e validade |
|---|---|---|---|
| A4, 63,5 × 38,1 mm (calibração do método) | Cabe, folga de 3,03 mm | Cabe, 11,35 mm | Cabe, 14,74 mm |
| 100 × 50 mm, QR de 4 pontos | Cabe, 18,40 mm | Cabe, 23,75 mm | Cabe, 27,14 mm |
| 60 × 40 mm, QR de 4 pontos | Cabe, 5,43 mm | Cabe, 13,75 mm | Cabe, 17,14 mm |
| 50 × 30 mm, QR de 4 pontos | **Faltam 4,07 mm** | Cabe, 4,25 mm | Cabe, 7,64 mm |
| 40 × 25 mm, QR de 3 pontos | **Faltam 9,07 mm** | **Faltam 0,75 mm** | Cabe, 2,64 mm |

- **"Como hoje":** tipo, nome em até 2 linhas, rótulo e fornecedor em até 2 linhas, rótulo e lote do fornecedor, recebido e validade.
- **"Enxuto":** código, nome em até 2 linhas e quatro campos de uma linha, cada um com o rótulo na mesma linha ("Fornecedor: ...").
- **No 40 × 25 mm,** o recebimento precisa perder mais uma linha, por exemplo o lote do fornecedor.
- **O código não cabe embaixo do QR do rolo:** em negrito, `ENT-20261016-001` tem 26,4 mm em 7 pt, 22,6 mm em 6 pt e 20,7 mm em 5,5 pt, contra os 16,5 mm do QR. No rolo, ele vai para o topo da coluna de texto (em 6 pt no 40 × 25 mm, de coluna de 24,5 mm).
- **Cortes com reticências:** em 30,5 mm o nome longo fica "MARACUJÁ AZEDO / SELECIONADO D…", e o fornecedor numa linha fica "Fornecedor: Cooperati…". Sem a palavra "Fornecedor:" a linha mostraria mais do nome (não medido).

### 3.5 Diálogo de impressão

- **Modelo:** um `CampoSelecao` "Modelo", porque a lista é curta e fixa. Por exemplo: "Folha A4 (21 etiquetas)" e "Rolo de 50 × 30 mm".
- **Folha:** continua como hoje, com a grade "Começar na etiqueta" e a contagem de folhas.
- **Rolo:** sem grade e sem início. O resumo diz quantas etiquetas saem, e o aviso troca para o rolo ("No driver da impressora, papel de 50 × 30 mm e escala de 100%").
- **Cópias:** não mudam.
- **Texto do QR:** quando há um registro só, o diálogo mostra o texto exato com um botão "Copiar", para a UltraLite. A escrita na área de transferência só funciona em contexto seguro, e o `localhost` conta (MDN, seção 7). Fora disso, o texto fica selecionável para copiar à mão.
- **Lembrar o modelo:** o último modelo escolhido fica guardado no próprio aparelho, porque a impressora está ligada a ele. É só uma conveniência: sem isso, o diálogo abre na folha A4.

### 3.6 Exportação para o BarTender

**Formato proposto:**

- UTF-8 com BOM e ponto e vírgula, como o `PlanilhaCsv` (`PlanilhaCsv.php:9-11`, `:22-27`), para abrir também no Excel em português.
- Cabeçalho sem acento, em minúsculas, com sublinhado.
- Datas como texto, no formato impresso (dd/mm/aaaa), para o BarTender não reinterpretar.
- Um arquivo por tipo, porque os campos são diferentes.
- **Uma linha por registro, com a coluna `copias`.** O BarTender tira a quantidade de um campo ("Get quantity from database field"). Uma linha por cópia só faria sentido se o driver não aceitasse cópias por campo: a mesma página da ajuda fala da opção "Driver does not support data-sourced copies".

| Arquivo | Colunas |
|---|---|
| Recebimentos | `tipo;codigo;conteudo_qr;materia_prima;fornecedor;lote_fornecedor;data_recebimento;data_validade;copias` |
| Lotes | `tipo;codigo;conteudo_qr;produto;data_fabricacao;data_validade;copias` |

Nenhuma coluna de custo, preço, quantidade recebida ou produzida, nem cliente. Dois detalhes do `PlanilhaCsv`:

- **Apóstrofo:** ele põe um apóstrofo antes de célula que começa com `=`, `+`, `-` ou `@` (`PlanilhaCsv.php:61-64`). Códigos e datas nunca começam assim, mas um nome que começasse levaria o apóstrofo para a etiqueta. Recomendo manter, porque protege quem abrir o arquivo no Excel, e registrar no guia.
- **Fim de linha:** o `fputcsv` usa `\n` (o parâmetro `eol` tem esse valor padrão no PHP local, saída de `ReflectionFunction('fputcsv')`). Se o BarTender exigir `\r\n` (**não verificado**), basta passar o parâmetro.

**No BarTender Professional, pela ajuda oficial:**

1. Menu File, Database Connection Setup, tipo Text File, caminho do arquivo e campo Encoding, que define o conjunto de caracteres do arquivo.
2. Delimitation: User Defined Delimiter, com `;`. A ajuda aceita qualquer delimitador de um caractere; o ponto e vírgula não é citado pelo nome.
3. "First record has field names": sim.
4. Ligar o campo ao QR: na Toolbox, Data Sources, Database Fields, arrastar `conteudo_qr` para o objeto do QR Code. A ajuda fala de objetos de código de barras em geral, sem citar o QR.
5. Cópias: Print, Quantity, Print Quantity Options, "Get quantity from database field", campo `copias`.

**Não verificado no BarTender:** a lista do campo Encoding (se oferece UTF-8 com esse nome), se o BOM é reconhecido, e se as telas das versões novas têm os mesmos nomes (a ajuda lida é das versões 10.1, 2016, 2019, 2021 e 2022). Modo de verificar: a avaliação de 30 dias da edição superior, num computador seu (pergunta 8).

**Na UltraLite:** ela não lê o arquivo. O caminho é o texto exato do QR no diálogo, com o botão Copiar, para colar ou digitar no formulário do modelo.

**Risco do modo de demonstração:** depois dos 30 dias, o BarTender troca um caractere de cada texto ou código impresso. Se a troca cair no código, `ENT-20261016-001` pode virar `ENT-20261016-007`, que é outro recebimento válido: a leitura acharia o registro errado, sem erro. O PDF do sistema não passa pelo BarTender e não tem esse risco.

### 3.7 Leitura com leitor 2D

**O campo aceita o leitor no modo teclado:**

- O formulário envia com Enter (`LerEtiqueta.vue:212`).
- O conteúdo completo é aceito, com até 200 caracteres (`:224`; `etiquetas.js:5`; `LerEtiquetaRequest.php:27`), e o texto é aparado (`LerEtiqueta.vue:138`).
- A quebra de linha que o leitor põe no fim já está nos exemplos (`etiquetas.json:35-37`).

**O foco é um problema:**

- O `ModalDialogo` foca o primeiro campo ou botão do diálogo, fora o de fechar (`ModalDialogo.vue:23-26`).
- Com conexão segura e a câmera ainda não pedida, o primeiro é o botão "Ligar a câmera" (`LerEtiqueta.vue:198-204`), que vem antes do campo (`:216-226`). O `localhost` conta como conexão segura, então esse é o caso comum no computador do escritório.
- Ali, o leitor digita sobre o botão, e os caracteres se perdem; o Enter liga a câmera. Num computador sem câmera, vem o erro, a tela foca o campo (`LerEtiqueta.vue:165-169`), e só a segunda leitura funciona.
- O teste do foco cobre só o caso sem conexão segura (`frontend/tests/LerEtiqueta.spec.js:178-188`).

**O dois-pontos trocado:**

- **Na Microsoft:** a tecla ";:" tem o código de varredura 0x27, e a "/?" tem o 0x35. O código identifica a tecla, não o caractere: quem dá o caractere é o layout do Windows (seção 7).
- **Nesta máquina:** o layout é `0x04160416`, português ABNT (`HKCU\Keyboard Layout\Preload` = `00000416`), e o Windows (`ToUnicodeEx`) devolveu `0x27` = "ç" e, com Shift, "Ç"; `0x35` = ";" e, com Shift, ":"; e `0x0C` = "-".
- **Leitor em inglês e Windows em ABNT:** o ":" chega como "Ç", ou "ç" com o Caps Lock ligado. Letras, números e hífen não mudam.
- **Leitor em ABNT e Windows em inglês:** o ":" chegaria como "?". Isso é inferência pela tabela da Microsoft, porque o layout americano não está carregado aqui.
- **Hoje:** a tela recusa antes de chamar o servidor, com "Código não reconhecido. Confira o código impresso embaixo do QR Code." (`LerEtiqueta.vue:88-92`), e o servidor também recusaria (`ConteudoDaEtiqueta.php:29-34`).

**Teste com os interpretadores** (servidor em PHP e tela em JavaScript, sem alterar o projeto):

| Caso | Hoje | Trocando `Ç`, `ç` e `?` por ":" antes do padrão |
|---|---|---|
| Os 26 exemplos de `etiquetas.json` | 26 de 26 iguais ao esperado, nos dois lados | 26 de 26 iguais, nos dois lados |
| Conteúdos válidos com "Ç" ou "ç" no lugar de ":" (8 no servidor, 2 na tela) | Recusados | Aceitos, com o resultado esperado |
| `GPROD1?3?ENT-20260912-003` | Recusado | Aceito |

**Vale aceitar.** Nenhum desses caracteres aparece num conteúdo válido, e o exemplo com acento (`PÃC-20260617-001`, `etiquetas.json:136`) continua recusado. Recomendo também:

- Focar o campo ao abrir o diálogo no computador (ponteiro fino); no celular, não, para não abrir o teclado da tela.
- Pôr no guia que o leitor deve usar o mesmo teclado do Windows (ABNT2). A forma de configurar depende do modelo do leitor (**não verificado**).

### 3.8 Rotas e permissões

| Rota | Permissão | Autorização | Limite |
|---|---|---|---|
| `GET /etiquetas/modelos` (no lugar de `folha`) | `permissao:etiquetas.imprimir` | Gate `imprimir-etiquetas` | `etiquetas-impressao`, 20 por minuto |
| `POST /etiquetas/recebimentos` e `/lotes`, com o campo `modelo` | Igual a hoje | Igual a hoje, mais `modelo` validado contra as chaves do `config`; `inicio` só na folha | Igual a hoje |
| `POST /etiquetas/recebimentos/dados` e `/etiquetas/lotes/dados` (CSV) | `permissao:etiquetas.imprimir` | Gate e policy `imprimirEtiqueta` em cada registro, como em `EtiquetaController.php:56` e `:86`; validação de itens e cópias do `ImprimirEtiquetasRequest` | Prefixo próprio, `etiquetas-dados`, 20 por minuto |

- **Sem permissão nova:** a exportação usa `etiquetas.imprimir`, porque são os mesmos dados da etiqueta impressa. A linha "Imprimir etiquetas" da matriz de permissões ganha as rotas novas. Se você preferir só gerente e administrador, entra uma linha `etiquetas.exportar` com `$gestao` (pergunta 5).
- **O custo continua fora:** os dados da etiqueta não leem custo (`EtiquetaService.php:81-114`), e os testes já garantem isso no texto (`EtiquetasEmPdfTest.php:167` e `:196`).
- **Proposta para o CSV:** ele sai desses mesmos dados, e não dos Resources. Um teste novo confere o cabeçalho exato e que nenhum valor de custo aparece, nos três níveis.
- **`conteudo_qr` no JSON:** não traz custo, porque só junta empresa e código.
- **Limite por minuto:** `LimitesPorMinutoTest.php:26-27` ganha a linha do prefixo novo.

### 3.9 Configuração

Recomendo o catálogo de modelos no `config/etiquetas.php`, igual para todos. A escolha é feita no diálogo e fica lembrada no aparelho. Para uma pequena agroindústria com uma ou duas impressoras, isso resolve:

- não precisa de migration nem de tela de administração;
- os modelos ficam no Git, cobertos por testes.

O ajuste fino continua no `.env` para a folha A4. No rolo, a calibração é do driver e do sensor da impressora (**não verificado**). Modelo por empresa, no banco, só se várias empresas da mesma instalação usarem rolos diferentes. Hoje há uma empresa na base (maior `id` = 1, consulta só de leitura).

### 3.10 Ponto de extensão

**Vale separar já, de forma leve.** Os dados da etiqueta (tipo, código, `conteudo_qr`, nome e campos) saem de um lugar, e cada saída recebe a mesma lista de etiquetas e cópias:

- PDF de folha (a view de hoje);
- PDF de rolo;
- CSV para o BarTender.

**Custo:** mexe no `EtiquetaService`, no controller e na view. Os 47 testes do servidor protegem o PDF A4.

**Benefício:**

- o CSV e o rolo não repetem a montagem dos dados;
- o teste de "sem custo" passa a valer para todas as saídas de uma vez;
- uma saída de comandos entra depois como mais uma classe que devolve texto.

**Comandos de impressora:** pela página oficial, o OS-214plus fala PPLA e PPLB. Uma saída futura para ele seria PPLB, e não ZPL. Mandar comandos crus exige um agente local, como o QZ Tray, que não foi avaliado aqui. Não recomendo criar agora uma interface genérica para isso: só a separação de dados e saídas.

### 3.11 Evidências sem demonstração ao vivo

| Evidência | Como sai | Automática? |
|---|---|---|
| PDFs de exemplo de cada rolo (lote e recebimento) e o A4 | Gerados por script a partir da base de demonstração | Sim, por script |
| CSV de exemplo de recebimentos e de lotes | Gerado pela rota nova | Sim, por script |
| Teste de pontos por módulo | PHPUnit lê a matriz de transformação do PDF e confere 4,00 pontos por módulo a 203,2 dpi (e 6,00 num modelo de 300 dpi) | Sim, na suíte |
| Página do PDF do tamanho do rolo | PHPUnit confere o `MediaBox` | Sim, na suíte |
| Imagens a 203 dpi | A simulação desta análise, com 1 pixel por ponto, salva como figura | Sim, por script |
| Guia do driver da Argox e do BarTender | Documento em `docs/etiquetas-termicas/` | Não. Os passos do driver dependem da tela real (**não verificado**) |
| Capturas da tela do sistema | Script com o Chromium do Playwright, como os de `docs/etiquetas-qrcode/` | Sim, por script |
| Capturas do BarTender lendo o CSV | Só com a avaliação de 30 dias instalada por você | Não |
| Etiqueta real impressa na Argox | Só com você, na agroindústria | Não |

### 3.12 Documentação que muda

| Arquivo | Trecho |
|---|---|
| `README.md:81-83` | "Não tem modelo para impressora térmica". Passa a descrever o rolo, o CSV e o limite do que foi testado |
| `README.md:281-362` | "Ler etiquetas no celular": acrescentar o leitor 2D no computador |
| `PRODUCT.md:50` | "Impressora térmica ... ficaram fora" |
| Central de ajuda | `frontend/src/ajuda/passo-a-passo.js:15-17` (Imprimir etiquetas), `frontend/src/ajuda/perguntas.js:56-65` (começar no meio da folha, imprimir de novo), `frontend/src/ajuda/glossario.js:28-30` (Etiqueta). Tópicos novos: rolo da impressora térmica e leitor de mão. A central está parada na etapa 1, então os textos entram quando ela voltar |
| Estudo, capítulo 14 | `:13-14` (faz e não faz), `:23` e `:26` (rotas e config), `:81` (a folha), `:189-199` (decisões e riscos), `:211` e `:221` (testes), `:324` e `:398` (papel e térmica) |
| Estudo, capítulo 24 | Lista de ADRs (`:21-22`) com uma decisão nova sobre os modelos, e `:271` ("impressora térmica" fora do escopo) |
| Estudo, capítulo 26 | `:46-47` (etiquetas e leitura) e `:223` (trabalho futuro "impressão térmica") |
| Estudo, capítulo 27 | Regerar com `medicoes/gerar_banco_de_perguntas.py` depois dos outros |
| Estudo, capítulo 30 | `:26`, `:64` e `:105` (impressão no roteiro e no plano B) |
| `docs/etiquetas-qrcode/README.md` | Acrescentar o caso do rolo ao `impressao_ponta_a_ponta.py` |

## 4. Plano em etapas

Uma etapa por vez, cada uma com testes e commit, e com a sua conferência antes da seguinte. A etapa 6 não depende das outras e pode vir antes.

| Etapa | O que muda | Arquivos | Testes | Tamanho |
|---|---|---|---|---|
| 1. Dados separados da saída, com o texto do QR | `doRecebimento` e `doLote` devolvem dados com `conteudo_qr` e sem imagem; o PNG é feito na hora do PDF; o JSON de recebimentos e lotes ganha `conteudo_qr` | `EtiquetaService.php`, `EtiquetaController.php`, `etiquetas.blade.php`, `RecebimentoResource.php`, `LoteResource.php` | Os 47 atuais seguem passando (o PDF A4 não muda); novos: `conteudo_qr` igual ao `montar`, sem custo nos três níveis, campo no JSON | Média |
| 2. Modelos e PDF de rolo | `config/etiquetas.php` com `modelos` (A4 como hoje e rolos de 1 coluna, mais o de 2 colunas que você indicar), cada um com papel, colunas, linhas, margens, espaço, orientação, dpi, pontos por módulo e leiaute (normal ou compacto); `GeradorDePdf` recebe o papel; `modelo` no pedido; `inicio` só na folha; `GET /etiquetas/modelos` | `config/etiquetas.php`, `EtiquetaService.php`, `GeradorDePdf.php`, a view, `ImprimirEtiquetasRequest.php`, `EtiquetaController.php`, `routes/api.php` | `MediaBox` do tamanho do modelo; uma etiqueta ou fileira por página; o texto mais longo cabe em cada modelo; `inicio` recusado no rolo; 420 etiquetas no rolo dentro de 120 s e 256 MB; A4 igual a hoje | Grande |
| 3. QR do rolo com pontos inteiros | No rolo, QR em SVG com módulo = pontos × 25,4 ÷ dpi, em posição múltipla de 1 ponto; na folha, o PNG continua; medir a junção de módulos vizinhos | `EtiquetaService.php`, a view, `config/etiquetas.php` | Matriz de transformação do PDF com 4,00 pontos por módulo a 203,2 dpi e 6,00 a 300 dpi; versão 2 até a empresa 9999, com caixa reservada para a versão 3; tempo e memória de 420 | Média |
| 4. Diálogo com o modelo | `CampoSelecao` do modelo; grade só na folha; resumo e aviso por modelo; texto do QR com "Copiar"; modelo lembrado no aparelho | `ImprimirEtiquetas.vue`, `frontend/src/api/etiquetas.js` | `ImprimirEtiquetas.spec.js`: a grade some no rolo; o pedido manda `modelo` e não manda `inicio` no rolo; "Copiar" escreve o texto exato; o modelo volta escolhido | Média |
| 5. Dados para o BarTender | Duas rotas de CSV, feitas dos dados da etapa 1; botão "Baixar dados para o BarTender" no diálogo | `EtiquetaController.php`, `routes/api.php`, `PlanilhaCsv.php`, `ImprimirEtiquetas.vue` | Cabeçalho exato; nenhum custo nos três níveis; policy por registro e recusa de outra empresa; limite com prefixo próprio; matriz | Pequena a média |
| 6. Leitor 2D | `Ç`, `ç` e `?` viram ":" antes do padrão, nos dois interpretadores; exemplos novos no `etiquetas.json`; foco no campo ao abrir, só no computador | `ConteudoDaEtiqueta.php`, `frontend/src/etiquetas.js`, `etiquetas.json`, `LerEtiqueta.vue` | Os exemplos novos rodam nas duas suítes; uma leitura com "Ç" pela API em `LeituraDeEtiquetaTest`; foco no campo em `LerEtiqueta.spec.js` | Pequena |
| 7. Evidências e documentação | Guia do driver e do BarTender, PDFs e CSV de exemplo, figuras a 203 dpi, capturas, caso de rolo no script de ponta a ponta, e os trechos da seção 3.12 | `docs/etiquetas-termicas/`, `docs/etiquetas-qrcode/`, `README.md`, `PRODUCT.md`, central de ajuda, capítulos 14, 24, 26, 27 e 30 | `conferir_documento.py` do estudo; os scripts rodam sem erro | Média |

## 5. Riscos e o que não fazer

- **Não substituir o rótulo do produto.** Tabela nutricional, selo do SUSAF e código de barras continuam no rolo pré-impresso e no modelo do BarTender. O sistema só entrega dados e imprime a etiqueta interna.
- **Não pôr custo, preço, quantidade nem cliente** no QR, no PDF ou no CSV.
- **Não mudar o formato `GPROD1`.** As etiquetas já impressas continuam valendo, porque o QR não guarda endereço nem layout.
- **Não imprimir com o BarTender em modo de demonstração.** A troca de um caractere pode transformar um código em outro código válido (seção 3.6).
- **Não ajustar à página.** Escala diferente de 100% muda o tamanho do módulo e tira o texto da etiqueta. O tamanho do papel no driver tem de ser o do modelo.
- **Não prometer integração com o BarTender** além do que existir: um CSV que a edição superior lê e o texto para digitar na UltraLite. Nada foi testado na Argox nem no BarTender.
- **Não fazer ZPL nem QZ Tray agora.** O OS-214plus não lista PPLZ, e o agente local é outra instalação na máquina do cliente.
- **Caminho não testado:** o PDF aberto no navegador, mandado ao driver da Seagull. Se o navegador mandar a página como imagem, o vetor vira pontos do jeito dele (**não verificado**; o guia precisa de um teste com régua e leitura no celular).
- **Papel:** a etiqueta de térmica direta pode desbotar com calor e luz, e a câmara fria pede material próprio (**não verificado**; depende do rolo comprado).
- **Desempenho:** o SVG custa 2,4 vezes o tempo do PNG em 420 etiquetas. No `php artisan serve`, que atende um pedido por vez, um PDF grande segura as outras telas.
- **Versão do QR:** da empresa 99999 em diante, o QR passa para a versão 3 e cresce 4 módulos. O leiaute do rolo precisa reservar essa caixa.
- **Central de ajuda parada:** os textos novos de ajuda dependem de ela voltar (achado A-50 do estudo).

## 6. Perguntas que dependem de você

1. **Rolo da etiqueta interna:** existe um rolo em branco para recebimentos e lotes, ou só o rolo pré-impresso do produto? Qual o tamanho, quantas colunas e qual o espaço entre as etiquetas?
2. **Impressora:** é o OS-214plus mesmo, ou o OS-214 Pro ou o OS-2140? É de 203 dpi? Na etiqueta da impressora aparece PPLA, PPLB ou PPLZ?
3. **BarTender:** a agroindústria tem só a UltraLite? Comprar uma edição superior é possível? Se não for, o CSV fica como caminho documentado, e o uso diário é o PDF de rolo e o texto copiado.
4. **Rótulo do produto:** o modelo do BarTender do produto deve receber do sistema o lote, a fabricação e a validade? Deve levar também o QR do lote? Isso define as colunas do CSV de lotes.
5. **Exportação:** qualquer nível exporta o CSV, como na impressão, ou só gerente e administrador?
6. **Configuração:** pode ficar no `config`, igual para todos, com a escolha lembrada no aparelho?
7. **Leitor de mão:** aceitar `Ç`, `ç` e `?` como dois-pontos, e focar o campo de digitação ao abrir a leitura no computador?
8. **Evidência do BarTender:** você quer instalar a avaliação de 30 dias da edição superior no seu computador, para tirar as capturas com o CSV? É uma instalação na sua máquina, decisão sua.
9. **Leitor 2D:** existe um leitor de mão para testar? Qual modelo?
10. **Banca:** quais etapas cabem antes da banca? A sugestão mínima é 1, 2, 3 e 7 (o PDF de rolo com as provas), e depois 6, 4 e 5.

## 7. Experimentos e fontes

### Experimentos

Rodaram numa pasta temporária fora do repositório, apagada depois de escrever este relatório. Os números estão nas seções acima. O banco `agroindustria_tcc` só foi lido: o maior nome de produto, matéria-prima e fornecedor, e o maior `id` de empresa.

| Experimento | Como | Resultado |
|---|---|---|
| QR de hoje | Mesmas opções de `EtiquetaService::qrCode`, para três conteúdos | Versão 2 e 198 px até a empresa 9999; versão 3 e 222 px com 10 dígitos |
| Versão por número da empresa | Matriz do chillerlan, nível Q, modo alfanumérico | Até 28 caracteres (empresa 9999), versão 2; com 29 ou mais, versão 3 |
| PDF de 50 × 30 mm | Dompdf do projeto, QR em SVG, em PNG de 4 px por módulo e o PNG de hoje | SVG vetorial com 1,417 pt por módulo; PNG exato com 1 pixel por ponto |
| Simulação a 203,2 dpi | Chromium do Playwright, 1 pixel por ponto, posição inteira; contagem de cinza e de corridas; leitura com o leitor do chillerlan | SVG e PNG exatos: 0 cinza, 804 corridas de 4 pontos; hoje: 15,8% de cinza ou módulos de 6 e 7 pontos; os quatro leram |
| Texto nos rolos | Dompdf com `QuebraDeLinhas` e o método do teste da altura | Tabela da seção 3.4 |
| Tempo e memória | 21, 105 e 420 etiquetas em A4, PNG e SVG | 21: 0,5 s e 0,9 s; 105: 2,0 s e 3,8 s; 420: 7,6 s e 17,9 s |
| Teclado | `ToUnicodeEx` do Windows no layout carregado | 0x27 com Shift = "Ç"; 0x35 com Shift = ":" |
| Interpretadores | Os 26 exemplos e as variantes, no PHP e no Node, importando as funções do projeto | Seção 3.7 |

Uma primeira simulação, com escala fracionária no Chromium, deslocou a imagem em 0,03 ponto e criou cinza artificial. Ela foi descartada e refeita com 1 pixel por ponto.

### Fontes oficiais, lidas em 09/11/2026

Os endereços da Seagull redirecionam para `bartendersoftware.com`, o domínio atual da empresa.

- BarTender UltraLite: <https://www.bartendersoftware.com/software/ultralite>
- Atualizar a partir da UltraLite: <https://www.bartendersoftware.com/software/how-to-upgrade-ultralite>
- Comparação de edições: <https://www.bartendersoftware.com/software/bartender-feature-comparison>
- Seleção de edição e modo de demonstração (ajuda 10.1): <https://help.seagullscientific.com/10.1/en/content/Managed/EditionSelection.html>
- Usar bancos de dados no BarTender (ajuda 2022): <https://help.seagullscientific.com/2022/en/Subsystems/GSM/Content/GS_User_Databases.htm>
- Assistente de arquivo de texto (ajuda 10.1): <https://help.seagullscientific.com/10.1/en/Content/HIDD_DB_WIZARD_ASCII_PAGE.htm>
- Opções do arquivo de texto (ajuda 10.1): <https://help.seagullscientific.com/10.1/en/Content/HIDD_DB_SETUP_ASCII_OPTIONS_PAGE.htm>
- Tipos de delimitação (ajuda 2016): <https://help.seagullscientific.com/2016/en/content/Delimitation_Types.htm>
- Quantidade tirada do banco (ajuda 2021): <https://help.seagullscientific.com/2021/en/Content/file_idfs_serialset.htm>
- Tipos de banco aceitos (ajuda 2019): <https://help.seagullscientific.com/2019/en/Content/DB_Types_LandingPage.htm>
- Argox OS-214plus: <https://api.argox.com/products-detail/os-214plus>
- Driver da Seagull para o Argox OS-2140D PPLB: <https://www.bartendersoftware.com/downloads/printer-drivers/argox-os-2140d-pplb>
- Códigos de varredura do teclado (Microsoft): <https://learn.microsoft.com/en-us/windows/win32/inputdev/about-keyboard-input>
- Escrita na área de transferência em contexto seguro (MDN): <https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText>
- Contextos seguros e `localhost` (MDN): <https://developer.mozilla.org/en-US/docs/Web/Security/Secure_Contexts>
- SVG no dompdf: `backend/vendor/dompdf/dompdf/README.md:34` e `:209-212`
