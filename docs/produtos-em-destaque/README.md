# Produtos em destaque

Capturas feitas em 20/11/2026 numa cópia temporária do banco, apagada depois, com duas empresas de teste: Frutas do Brasil (500 produtos, todos em kg, 1.000 lotes) e Serra Azul (25 produtos em kg, L, un e cx). Empresas e pessoas são fictícias. As regras estão em `backend/app/Support/LugaresDoComparativo.php` e em `backend/config/painel.php`.

| Captura | O que mostra |
|---|---|
| `01` e `02` | Comparativo por produto, em volume produzido, com 500 produtos e nenhum destaque, em 1280 e 390 px: "Mostrando 10 de 500 produtos", os 10 que mais saíram e a linha dos outros. |
| `03` e `04` | O mesmo depois de destacar 3 produtos: eles entram primeiro, com a marca "(em destaque)", e os 7 lugares que sobram vão para os mais expedidos. |
| `05` | Setembro: dois destacados sem lote no período aparecem com a barra vazia e a nota "sem lote no período". |
| `06` | Filtro "Em destaque" no painel: só os produtos marcados. Como os três são em kg, a régua volta a mostrar o custo por kg. |
| `07` e `08` | 25 produtos com unidades diferentes, em custo de matéria-prima: a escolha é medida em reais de matéria-prima, e a linha dos outros mostra só o custo e a contagem. |
| `09` e `10` | O mesmo com 3 produtos em destaque, um de cada unidade. |
| `11` e `12` | Formulário do produto com a caixa "Destacar no painel", o que saiu nos últimos 90 dias e os lugares em uso. |
| `13` | Lista de produtos com a marca "em destaque". |
