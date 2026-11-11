import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { join, relative } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const SRC = fileURLToPath(new URL('../src/', import.meta.url))

const VERBOS_DE_UM_APARELHO_SO = /(?<!\p{L})(toque|toques|tocar|clique|cliques|clicar)(?!\p{L})/giu

function arquivos(pasta) {
  return readdirSync(pasta, { withFileTypes: true }).flatMap((item) => {
    const caminho = join(pasta, item.name)
    if (item.isDirectory()) return arquivos(caminho)
    return /\.(vue|js)$/.test(item.name) ? [caminho] : []
  })
}

test('os textos da tela e da ajuda usam verbos que servem no computador e no celular', () => {
  const achados = arquivos(SRC).flatMap((arquivo) =>
    readFileSync(arquivo, 'utf8')
      .split('\n')
      .flatMap((linha, indice) =>
        [...linha.matchAll(VERBOS_DE_UM_APARELHO_SO)].map(
          ([palavra]) => `${relative(SRC, arquivo).replaceAll('\\', '/')}:${indice + 1} "${palavra}"`,
        ),
      ),
  )

  assert.deepEqual(achados, [])
})
