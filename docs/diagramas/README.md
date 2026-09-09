# Diagramas de modelagem

Os cinco diagramas que a aula de Arquitetura e Modelagem lista, gerados a
partir do sistema real e conferidos contra o banco e o código.

| Arquivo | Diagrama | Notação |
|---|---|---|
| `1-casos-de-uso` | Casos de uso | UML: atores, elipses e fronteira do sistema |
| `2-modelo-entidade-relacionamento` | DER / MER | Pé de galinha, com colunas e chaves |
| `3-diagrama-de-classes` | Classes | UML: atributos, métodos e relações |
| `4-diagrama-de-sequencia` | Sequência | UML: linhas de vida e fragmentos alternativos |
| `5-diagrama-de-componentes` | Componentes | UML: componentes e as três camadas |

Cada um traz o título e o subtítulo desenhados na própria imagem, e vem em
dois formatos:

- **`.png`** em 2,5x, para colar no Word ou em slides sem pixelizar
- **`.svg`** vetorial, que não perde qualidade em escala nenhuma e é o
  formato preferível quando o editor aceita

## O que foi verificado

Os diagramas descrevem o sistema como ele é, não uma versão idealizada:

- As permissões dos casos de uso saem das seis Policies
- As colunas do DER são as que existem no PostgreSQL
- Os métodos do diagrama de classes existem nos arquivos
- A sequência segue a ordem real: token, autorização, validação, transação
