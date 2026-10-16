# Crítica da tela de login (antes)

Feita em 16/10/2026 na branch `feat/avisos-amarelos-e-login`, com capturas e medições pelo Playwright.

Avaliação simplificada, sem detector automático de anti-padrões. As evidências vêm das capturas e medições com Playwright em `antes/` (`medicoes.json`).

Arquivos avaliados: `frontend/src/views/auth/LoginView.vue`, `frontend/src/layouts/AcessoLayout.vue`, `frontend/src/components/ui/CampoSenha.vue`, `frontend/src/api/http.js`, `frontend/src/main.js`.

## Nota pelas 10 heurísticas de Nielsen

| N.º | Heurística | Nota | Problema principal |
|---|---|---|---|
| 1 | Visibilidade do estado do sistema | 2 | "Entrando..." existe, mas quem perde a sessão volta ao login sem nenhum aviso. |
| 2 | Correspondência com o mundo real | 2 | "Verifique se a API está no ar" é jargão; o diagrama fala em "calculado", não em lote. |
| 3 | Controle e liberdade | 3 | Esqueci minha senha e Criar conta existem e funcionam. |
| 4 | Consistência e padrões | 3 | Mesmo verde e mesma Archivo do sistema; a etiqueta do lote, marca do sistema, não aparece. |
| 5 | Prevenção de erros | 2 | Sem aviso de Caps Lock; o botão de mostrar a senha só aparece depois de digitar. |
| 6 | Reconhecer em vez de lembrar | 3 | Rótulos visíveis, preenchimento automático do navegador. |
| 7 | Flexibilidade e eficiência | 3 | Enter envia, o navegador preenche, e a tela pedida antes do login é aberta depois dele. |
| 8 | Estética e minimalismo | 2 | Metade da tela é verde vazio; o diagrama é pequeno e abstrato. |
| 9 | Reconhecer e corrigir erros | 2 | "Tentativas demais" não diz quanto esperar; "sem conexão" não diz o que fazer. |
| 10 | Ajuda e documentação | 2 | Nada diz a quem pedir acesso quando a pessoa não tem conta própria. |
| | **Total** | **24 de 40** | **Aceitável** |

## Veredito de especificidade

A tela é genérica na composição: metade da tela com a cor da marca e metade com um formulário branco centralizado é o padrão de qualquer sistema. O que tem de próprio, o diagrama dos três registros, é pequeno, abstrato (caixas e curvas, como um organograma) e some no celular, onde a marca vira só uma faixa verde com o nome. A peça mais reconhecível do sistema, a etiqueta do lote com o furo e o código, não aparece em lugar nenhum. Quem vê a tela por cinco segundos entende "sistema verde", não "sistema de lotes de agroindústria".

## O que funciona

- O formulário é sólido: rótulos visíveis, `autocomplete` certo nos dois campos, botão de senha com `aria-pressed`, erro de campo com ícone e anúncio para leitor de tela, "Entrando..." com o botão bloqueado.
- A cor e a fonte já são as do sistema, então a passagem para o Painel não estranha.
- O diagrama acerta a ideia (três registros geram o resto); só falta forma e escala.

## Problemas prioritários

1. **[P1] Composição padrão, sem o lote.** A identidade fica num diagrama pequeno no meio de um campo verde vazio (no computador, mais da metade da área verde não tem nada). Correção: dar à marca um objeto do mundo do produto, em escala de cartaz, e reaproveitar a linguagem do sistema (etiqueta, cadeia de marcos). Comando: `shape`.
2. **[P1] Celular sem identidade.** No celular, o diagrama e a legenda somem; sobra o nome sobre verde. Correção: cabeçalho compacto com um traço próprio do sistema, mantendo o formulário logo no início. Comando: `adapt`.
3. **[P1] Sessão expirada em silêncio.** Quando o token vence (12 horas) ou é revogado, a pessoa cai no login sem explicação e pode achar que errou alguma coisa. Correção: mostrar "Sua sessão terminou. Entre de novo para continuar." Depende de o login saber por que foi aberto. Comando: `harden`.
4. **[P2] Mensagens de erro que não ajudam a corrigir.** "Sem conexão com o servidor. Verifique se a API está no ar." é técnica; "Tentativas demais" não diz quanto esperar, embora o servidor informe os segundos; senha errada aparece só embaixo do e-mail. Os avisos gerais aparecem no topo e empurram o formulário para baixo. Comandos: `clarify` e `harden`.
5. **[P2] Senha.** Sem aviso de Caps Lock; "mostrar" em minúsculas, com 32 px de altura (abaixo dos 44 px no celular), e só depois de digitar. Comando: `harden`.

## Alertas por perfil de usuário

- **Operador no chão de fábrica, no celular e com pressa** (perfil do PRODUCT.md): o botão "mostrar" tem 32 px e é difícil de acertar com a mão molhada ou de luva; com o Caps Lock ligado por engano, a senha falha sem nenhuma pista.
- **Pessoa com pouca prática com computador**: "API" não quer dizer nada; depois de três erros, a mensagem de muitas tentativas não diz quando tentar de novo; sessão expirada sem aviso parece defeito.
- **Quem usa leitor de tela ou só o teclado**: a ordem de tabulação é boa (e-mail, senha, mostrar, esqueci, entrar); o diagrama tem título acessível; falta anunciar o motivo de a tela ter sido aberta quando a sessão termina.

## Observações menores

- "Criar conta" tem 16 px de altura no computador (é link dentro de frase, aceitável, mas fica no limite).
- A legenda "Três registros à esquerda. Tudo à direita é calculado." descreve o sistema por dentro, não o que a pessoa ganha.
- "Agroindústria" como subtítulo é genérico; o nome "Gestão da Produção" é provisório (decisão do autor).

## Perguntas para pensar

- Se a pessoa saísse depois de ver só esta tela, o que ela contaria uma hora depois? Hoje: "uma tela verde com um diagrama".
- E se a primeira coisa vista fosse o mesmo objeto que ela vai usar o dia inteiro dentro do sistema?
