# Etiquetas com QR Code: testes de ponta a ponta

Os dois scripts desta pasta usam o sistema num navegador, como uma pessoa usaria, e conferem
o resultado. Eles completam os testes do servidor e da tela, que conferem as regras por partes.

| Arquivo | O que faz |
| --- | --- |
| `leitura_ponta_a_ponta.py` | Lê etiquetas com uma câmera falsa, que mostra um QR Code gerado na hora: a do recebimento no registro do lote, no computador e no celular; a do lote na expedição; as duas na rastreabilidade; e as recusas (etiqueta do tipo errado, de outra empresa e um QR Code que não é do sistema). Confere também que o funcionário não recebe custo, que nada é carregado do jsdelivr ou do unpkg e que o `.wasm` do leitor vem do próprio sistema. 15 conferências. |
| `impressao_ponta_a_ponta.py` | Salva um recebimento no computador e no celular, imprime 30 cópias começando na etiqueta 15 e confere no PDF as páginas e as etiquetas de cada página (7, 21 e 2). Imprime 2 cópias de um lote começando na etiqueta 21 (1 e 1). Gera uma folha com 7 recebimentos e transforma a folha em imagem. 12 conferências. |
| `quadros_da_camera.php` | Usado pela leitura: grava o vídeo da câmera falsa com o QR Code. |
| `capturas/` | As imagens que os scripts gravam a cada rodada, usadas na apresentação. |

## Antes de rodar

1. Python 3.12 com o Playwright (`pip install playwright`), de preferência num ambiente virtual
   fora do projeto. Nesta máquina, ele fica em `C:\dev\ferramentas\venv-playwright`.
2. O Chromium do próprio Playwright, sem usar o Chrome instalado. Os scripts procuram em
   `C:\dev\ferramentas\ms-playwright`. Para instalar lá, uma vez só, no PowerShell:

   ```powershell
   $env:PLAYWRIGHT_BROWSERS_PATH = "C:\dev\ferramentas\ms-playwright"
   python -m playwright install chromium
   ```

3. As telas no ar em <http://localhost:5173>, com `iniciar-sistema.bat` ou `npm run dev` na
   pasta `frontend`.
4. O banco principal com os dados de demonstração e o funcionário de exemplo, e a senha dele em
   `SEED_SENHA_FUNCIONARIO` no `backend/.env` (veja "Usuários de exemplo" no README). A leitura
   precisa de pelo menos um recebimento e um lote com saldo e dentro da validade no dia.
5. O PHP com a extensão `gd` e o `psql` e o `pg_dump` do PostgreSQL 17.

## Como rodar

Na pasta do projeto, com o Python do item 1:

```
python docs/etiquetas-qrcode/leitura_ponta_a_ponta.py
python docs/etiquetas-qrcode/impressao_ponta_a_ponta.py
```

Cada conferência aparece numa linha, com `ok` ou `FALHA`, e a última linha diz quantas
passaram. O script termina com erro se alguma falhar.

Não rode um script junto com o outro, nem junto com `docs/artigo/capturar_figuras.py`: os três
usam a mesma cópia do banco e a mesma porta.

## O que os scripts fazem com o banco

1. Copiam o banco principal para uma base temporária, `agroindustria_tcc_figuras`.
2. Sobem uma API na porta 8001 apontada para essa cópia. As telas continuam vindo de 5173, mas
   os pedidos à API vão para a cópia.
3. Entram como funcionário, leem, salvam recebimentos e geram os PDFs, tudo na cópia.
4. Apagam a cópia no fim, mesmo se der erro.

O banco principal não muda.

## Onde ficam os resultados

- As capturas vão para `capturas/`, no lugar das anteriores.
- Os PDFs vão para `C:\dev\ferramentas\previas\pdfs` (variável `PDFS`) e os vídeos da câmera
  falsa para `C:\dev\ferramentas\previas\quadros` (variável `QUADROS`), fora do projeto.

Se algum caminho for diferente nesta máquina, defina antes: `PLAYWRIGHT_BROWSERS_PATH`, `PHP`
(padrão `C:\dev\php84\php.exe`), `PG_BIN` (padrão `C:\Program Files\PostgreSQL\17\bin`),
`FRONT` (padrão `http://localhost:5173`) e `PORTA_API` (padrão `8001`).
