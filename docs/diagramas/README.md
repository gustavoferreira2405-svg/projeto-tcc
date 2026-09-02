# Diagramas de modelagem

Cinco diagramas UML e o modelo de dados, gerados a partir do sistema real e
conferidos contra o banco e o código.

| Arquivo | Diagrama | Responde |
|---|---|---|
| `1-casos-de-uso` | Casos de uso | Quem usa e o que cada perfil pode fazer |
| `2-modelo-entidade-relacionamento` | DER | Tabelas, colunas e relacionamentos |
| `3-diagrama-de-classes` | Classes | Objetos do código e como se conectam |
| `4-sequencia-registrar-lote` | Sequência | Passo a passo do registro de um lote |
| `5-componentes` | Componentes | Blocos do sistema e a assimetria escrita/leitura |

Cada um vem em dois formatos:

- **`.png`** para colar no Word ou em slides. Renderizado em 2,5x, então
  aguenta ampliação sem pixelizar.
- **`.svg`** vetorial, para quem for diagramar em ferramenta que aceite. Não
  perde qualidade em nenhuma escala e é o formato preferível se o editor
  suportar.

## Como foram gerados

O código-fonte de cada diagrama está em `docs/arquitetura` (dentro do
documento de arquitetura), em sintaxe Mermaid. Para regerar depois de alterar
o sistema, edite o Mermaid e renderize de novo.
