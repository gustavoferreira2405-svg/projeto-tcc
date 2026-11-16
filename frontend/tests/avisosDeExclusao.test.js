import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

import { avisoDaExpedicaoExcluida } from '../src/avisosDeExclusao.js'

const tela = (caminho) => readFileSync(new URL(`../src/${caminho}`, import.meta.url), 'utf8')

test('a exclusão da expedição diz o número dela, na lista e no detalhe', () => {
  assert.equal(avisoDaExpedicaoExcluida(68), 'Expedição #68 excluída. As quantidades voltaram ao saldo dos lotes.')
  for (const caminho of ['views/expedicoes/ListaExpedicoesView.vue', 'views/expedicoes/DetalheExpedicaoView.vue']) {
    assert.match(tela(caminho), /avisoDaExpedicaoExcluida\(/, `${caminho} deveria avisar com avisoDaExpedicaoExcluida`)
  }
})

test('o recebimento é descrito pelo código, e o lote também', () => {
  assert.match(tela('views/estoque/RecebimentosView.vue'), /descreverItem:\s*\((\w+)\)\s*=>\s*\1\.codigo\b/)
  for (const caminho of ['views/lotes/ListaLotesView.vue', 'views/lotes/DetalheLoteView.vue']) {
    assert.match(tela(caminho), /`Lote \$\{[\w.]*codigo_lote\} excluído/, `${caminho} deveria avisar com o código do lote`)
  }
})
