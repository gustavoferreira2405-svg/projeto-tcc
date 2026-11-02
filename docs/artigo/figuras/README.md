# Figuras do artigo

Geradas em 21/10/2026, com o sistema do ramo `feat/campos-com-busca` e a base de demonstração da agroindústria fictícia "Polpa do Vale Agroindústria Ltda". Os diagramas 04 e 04b foram refeitos em 02/11/2026, com o código do recebimento (`codigo`), criado com as etiquetas.

Nenhuma imagem traz título, número ou fonte dentro dela: no Word, a legenda vai acima e a fonte abaixo. O N de cada legenda segue a ordem em que a figura aparecer no texto. A numeração das seções é a do v8 e pode mudar.

## Diagramas

PNG com 2000 px de largura e SVG editável. Textos em Arial, com corpo entre 2,4 mm e 3,2 mm de altura impressos a 16 cm. Os três registros operacionais estão em verde com borda grossa; o resto, em cinza. Tudo continua legível em preto e branco.

| Arquivo | Onde entra | Legenda sugerida | Fonte | O que mostra |
| --- | --- | --- | --- | --- |
| `01-ciclo-scrum.png` | 4.2 Desenvolvimento com Scrum | Figura N – Ciclo do Scrum adaptado e as nove *sprints* do desenvolvimento | Fonte: elaborado pelo autor (2026). | Em cima, as cinco fases da DSR, com projeto e desenvolvimento e demonstração e avaliação repetidas a cada *sprint*. No meio, o Scrum adaptado a um trabalho individual: *Product Backlog*, *Sprint Planning*, *sprint* de até duas semanas, incremento com a Definição de Pronto, *Sprint Review* e *Sprint Retrospective*, com a volta para a próxima *sprint* e os novos itens no *Product Backlog*. Embaixo, as nove *sprints* em ordem, com as duas apresentações à banca na linha do tempo. |
| `01-dsr-incremental.png` | Seção 4 (metodologia), no lugar da Figura 1 atual | Figura 1 – Etapas da DSR com o desenvolvimento incremental inspirado no Scrum | Fonte: elaborado pelo autor (2026). | As cinco fases da DSR, com "Projeto e desenvolvimento" em destaque e detalhado num ciclo de *Backlog*, etapa curta e incremento testado, que volta ao *Backlog* e é avaliado pelo orientador e pela banca. |
| `02-tres-registros.png` | Onde o texto apresenta a ideia central dos três registros | Figura N – Três registros operacionais e as informações calculadas a partir deles | Fonte: elaborado pelo autor (2026). | Recebimento, lote de produção e expedição em cima; embaixo, numa faixa calculada a cada consulta, cada informação cruza as linhas dos registros de que depende, e os alertas e os relatórios saem dessas informações. |
| `03-arquitetura.png` | 5.2 Arquitetura | Figura N – Arquitetura do sistema | Fonte: elaborado pelo autor (2026). | O usuário, o *front-end* em Vue, a API REST com *token* do Sanctum e as camadas do *back-end* em Laravel, na ordem do pedido. Ao lado, a matriz de permissões, as *Policies* e os *Gates*, consultados pela validação e pelos *controllers*, e os *API Resources*. Cada bloco indica o contêiner Docker em que roda (web, api e banco), orquestrados pelo Docker Compose. |
| `04-modelo-de-dados.png` | 5.2, depois da arquitetura | Figura N – Modelo de dados do domínio | Fonte: elaborado pelo autor (2026). | As 12 tabelas do domínio em notação pé de galinha, só com as chaves e os atributos citados no texto; as ligações com `users` (quem registrou) estão descritas na nota. |
| `04b-modelo-de-dados-completo.png` | Apêndice, se houver | Figura N – Modelo de dados do domínio com as ligações de quem registrou | Fonte: elaborado pelo autor (2026). | O mesmo diagrama, com as ligações de recebimentos, lotes e expedições com `users` desenhadas. |
| `08-etiquetas-qrcode.png` | 6.2 Rastreabilidade dos lotes, depois dos parágrafos do QR Code | Figura N – Etiquetas com QR Code no fluxo dos três registros operacionais | Fonte: elaborado pelo autor (2026). | A etiqueta do recebimento, lida no registro do lote, e a etiqueta do lote, lida na expedição; a expedição sem etiqueta. O ícone é genérico, sem código de exemplo, porque a funcionalidade ainda está em desenvolvimento. |

## Capturas de tela

Todas feitas sem salvar nada (ver "O que o script faz com o banco"). Computador: janela de 1280 × 800 com escala 2, só a área de conteúdo, sem o menu lateral, com até 1000 px de largura. Celular: 390 px de largura com escala 3, modo celular e toque. Onde há partes separadas por linha tracejada, houve recorte e o trecho do meio ficou de fora, mantendo a ordem da tela.

| Arquivo | Onde entra | Legenda sugerida | Fonte | O que mostra | Tela e nível | Janela | Registro usado |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `05-registros-celular.png` | Seção 6, nos registros operacionais | Figura N – Registro de recebimento, de lote de produção e de expedição no celular | Fonte: elaborado pelo autor (2026). | Os três registros como o funcionário faz no chão de fábrica: (A) o recebimento com o preço que ele digita da nota; (B) a matéria-prima ligada ao recebimento e a prévia de rendimento, sem valores em dinheiro; (C) a lista de lotes com saldo, do que vence primeiro para o último. | Novo recebimento, novo lote e nova expedição; funcionário | 390 px de largura, recorte de 1,5 tela (1266 px) | (A) Acerola in natura, lote AC-202609-512 digitado, Fazenda Santa Rita, 400 kg a R$ 3,10, 29/09/2026; (B) Polpa de Manga, 93 kg em 18/09/2026, com 150 kg da entrega MA-202609-478, do Sítio Boa Esperança; (C) Distribuidora Frios do Norte, 30/09/2026, lista de lotes aberta |
| `06-importacao-nfe.png` | Seção 6, no recebimento de matéria-prima | Figura N – Conferência de uma NF-e importada pelo XML | Fonte: elaborado pelo autor (2026). | O fornecedor reconhecido pelo CNPJ e os dois primeiros itens já preenchidos, com lote e validade vindos da nota e a pergunta de quantos kg vêm em cada caixa. A importação não foi confirmada. | Importar nota fiscal; gerente | 1280 × 800, escala 2 | `backup/nfe-exemplo-demonstracao.xml` (NF-e 4871 da Cooperativa dos Fruticultores do Vale), com 10 kg por caixa |
| `07-rastreabilidade.png` | 6.2 Rastreabilidade dos lotes | Figura N – Rastreabilidade de um lote de produção e recall por matéria-prima | Fonte: elaborado pelo autor (2026). | (A) De onde veio e para onde foi um lote: o lote, a primeira das três matérias-primas da origem e o primeiro dos cinco clientes do destino. (B) Recall: a consulta, o resumo, os dois lotes que usaram a matéria-prima e o primeiro dos seis clientes a avisar. O telefone e o CNPJ dos clientes foram cortados. | Rastreabilidade, abas "Por lote de produção" e "Recall por matéria-prima"; gerente | 1280 × 800, escala 2 | (A) PAC-20260617-001, Polpa de Acerola; (B) Manga Tommy in natura, lote MA-202606-672 |
| `09-painel.png` | Seção 6, no painel gerencial | Figura N – Painel gerencial com os indicadores, os alertas e a evolução da produção | Fonte: elaborado pelo autor (2026). | (A) O período, o botão Exportar, os seis indicadores e o quadro "Precisa de atenção"; (B) o gráfico de evolução do volume produzido por mês. | Painel gerencial; gerente | 1280 × 800, escala 2 | Todo o histórico da base, de abril a setembro de 2026, sem filtro |
| `10-niveis.png` | Seção 5, nos níveis de acesso | Figura N – Menu lateral de cada nível de acesso | Fonte: elaborado pelo autor (2026). | O menu de (A) funcionário, (B) gerente e (C) administrador, na mesma altura: cada nível só vê o que pode abrir. | Menu lateral; os três níveis | 1280 × 1000, escala 2 | Início do funcionário e painel do gerente e do administrador |
| `11-codigo-permissoes.png` | Seção 5, na segurança, junto da figura dos níveis | Figura N – Trecho da matriz de permissões e de uma rota protegida | Fonte: elaborado pelo autor (2026). | As permissões de lote em `config/permissoes.php` e a rota de lotes em `routes/api.php`, que confere cada permissão com o *middleware* `permissao:`. | Código-fonte | 14 linhas, escala 3 | Lido dos arquivos na hora da geração |

## Tamanho no papel

| Arquivo | Pixels | Altura impressa a 16 cm de largura |
| --- | --- | --- |
| `01-ciclo-scrum.png` | 2000 × 968 | 7,7 cm |
| `01-dsr-incremental.png` | 2000 × 856 | 6,8 cm |
| `02-tres-registros.png` | 2000 × 1340 | 10,7 cm |
| `03-arquitetura.png` | 2000 × 2020 | 16,2 cm |
| `04-modelo-de-dados.png` | 2000 × 1724 | 13,8 cm |
| `04b-modelo-de-dados-completo.png` | 2000 × 1724 | 13,8 cm |
| `05-registros-celular.png` | 3624 × 3894 | 17,2 cm |
| `06-importacao-nfe.png` | 1588 × 1906 | 19,2 cm |
| `07-rastreabilidade.png` | 1996 × 2791 | 22,4 cm |
| `08-etiquetas-qrcode.png` | 2000 × 600 | 4,8 cm |
| `09-painel.png` | 1996 × 2673 | 21,4 cm |
| `10-niveis.png` | 1588 × 1760 | 17,7 cm |
| `11-codigo-permissoes.png` | 1836 × 1299 | 11,3 cm |

As figuras 06, 10 e 11 continuam legíveis numa largura menor, como 12 cm. A 05 junta três celulares lado a lado e precisa dos 16 cm inteiros: nessa largura, os rótulos das telas ficam com cerca de 1,8 mm.

## Como gerar de novo

Pré-requisitos:

1. Python 3.12 com o Playwright: `pip install playwright`. Os dois scripts usam o Google Chrome instalado. Para usar o Chromium do Playwright, rode `python -m playwright install chromium` e defina `NAVEGADOR=chromium`.
2. O sistema no ar com `iniciar-sistema.bat` (telas em http://localhost:5173).
3. As senhas dos usuários de exemplo no `backend/.env`: `SEED_SENHA_GERENTE`, `SEED_SENHA_FUNCIONARIO` e, se existir, `SEED_SENHA_ADMINISTRADOR`.

Na pasta do projeto:

```
python docs/artigo/gerar_diagramas.py
python docs/artigo/capturar_figuras.py
```

Para refazer só algumas capturas, passe os números: `python docs/artigo/capturar_figuras.py 05 07`. Para refazer só alguns diagramas, passe os nomes: `python docs/artigo/gerar_diagramas.py 02-tres-registros`.

Para mudar um diagrama, edite o SVG em `docs/artigo/diagramas` e rode `gerar_diagramas.py`. O modelo de dados sai de `diagramas/gerar_modelo_de_dados.py`: mude as tabelas ali, rode esse arquivo e depois `gerar_diagramas.py`.

Se algum caminho for diferente nesta máquina, defina antes: `PHP` (padrão `C:\dev\php84\php.exe`), `PG_BIN` (padrão `C:\Program Files\PostgreSQL\17\bin`), `FRONT` (padrão `http://localhost:5173`) e `PORTA_API` (padrão `8001`).

### O que o script faz com o banco

1. Copia o banco de demonstração para uma base temporária, `agroindustria_tcc_figuras`.
2. Sobe uma API na porta 8001 apontada para essa cópia. As telas continuam vindo de 5173, mas os pedidos à API vão para a cópia.
3. Entra com os usuários de exemplo, preenche os formulários sem salvar e lê a NF-e sem confirmar.
4. Apaga a base temporária no fim, mesmo se der erro.

Login, tokens, a leitura da NF-e e a auditoria ficam só na cópia. Em 21/10/2026, as contagens do banco principal foram conferidas antes e depois de gerar tudo, e ficaram iguais.

## Observações

- **Tabela da sequência do código:** `sequencias_de_codigo`, criada com as etiquetas, só guarda o último número do código do recebimento por empresa e dia. Fica fora do modelo de dados, como as tabelas internas do Laravel (tokens, cache e filas).
- **Administrador de exemplo:** a base não tem o administrador de exemplo, e o `.env` não tem `SEED_SENHA_ADMINISTRADOR`. A única conta de administrador é a do autor. Para o menu do administrador (figura 10), o script cria um acesso só na cópia temporária, sem senha, e recorta apenas o menu, sem nome nem e-mail. Se o administrador de exemplo for criado, o script passa a entrar com ele.
- **Autorização na arquitetura:** no código, a *Policy* é consultada em dois lugares. Na escrita, o *Form Request* a consulta antes do *controller*; na leitura e na exclusão, o próprio *controller* chama a *Policy*. Por isso, o diagrama põe as *Policies* e os *Gates* ao lado, ligados à validação e aos *controllers*.
- **Relatórios:** além da rastreabilidade e do painel, o CSV de custos sai do custo de matéria-prima. O diagrama 02 liga os relatórios às três informações.
- **Lote no celular (05 B):** aparece uma matéria-prima só, para caber a prévia na tela; o botão "Adicionar matéria-prima" mostra que podem ser várias.
- **Nome do autor na figura 07 (A):** a ficha do lote mostra "registrado por Gustavo", porque os dados de demonstração foram lançados pela conta do autor.
- **Contato dos clientes na figura 07:** os CNPJs dos clientes da base de demonstração têm dígitos verificadores válidos e os telefones parecem reais, então podem coincidir com empresas de verdade. A linha de telefone e CNPJ foi cortada nos dois painéis.
- **Scrum:** aparece sem itálico, como nome próprio do método e como no texto do artigo; *Backlog* continua em itálico.
