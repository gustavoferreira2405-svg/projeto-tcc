import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { test } from 'node:test'

import {
  ACOES_COM_VALORES,
  ACOES_DE_ACESSO,
  ROTULOS_DE_ACAO,
  ROTULOS_DE_ENTIDADE,
  ROTULOS_DE_SITUACAO,
  comoEstavaAoSerExcluido,
} from '../src/auditoria.js'

const MODELOS_FORA_DA_AUDITORIA = ['AuditLog', 'ExpedicaoItem', 'LoteMateriaPrima']

const doServidor = (caminho) => new URL(`../../backend/${caminho}`, import.meta.url)
const servico = readFileSync(doServidor('app/Services/AuditoriaService.php'), 'utf8')

test('toda ação que a auditoria grava tem nome na tela', () => {
  const acoes = new Set([...servico.matchAll(/->registrar\(\s*'(\w+)'/g)].map(([, acao]) => acao))
  assert.deepEqual([...acoes].sort(), ['atualizou', 'criou', 'excluiu', 'login', 'login_falhou', 'logout'])
  for (const acao of acoes) {
    assert.ok(ROTULOS_DE_ACAO[acao], `a ação "${acao}" aparece sem tradução na Auditoria`)
  }
  for (const acao of [...ACOES_DE_ACESSO, ...ACOES_COM_VALORES]) {
    assert.ok(acoes.has(acao), `"${acao}" não é uma ação que a auditoria grava`)
  }
})

test('todo registro que a auditoria grava tem nome na tela', () => {
  const modelos = readdirSync(doServidor('app/Models'))
    .filter((arquivo) => arquivo.endsWith('.php'))
    .map((arquivo) => arquivo.replace(/\.php$/, ''))
  const comNomeFixo = [...servico.matchAll(/->registrar\(\s*'\w+',\s*'(\w+)'/g)].map(([, entidade]) => entidade)

  for (const modelo of MODELOS_FORA_DA_AUDITORIA) {
    assert.ok(modelos.includes(modelo), `${modelo} não existe mais em app/Models`)
  }
  for (const entidade of [...modelos.filter((modelo) => !MODELOS_FORA_DA_AUDITORIA.includes(modelo)), ...comNomeFixo]) {
    assert.ok(
      ROTULOS_DE_ENTIDADE[entidade],
      `${entidade} aparece sem tradução na Auditoria. Dê um nome em src/auditoria.js ou, se ele nunca vai para a auditoria, ponha em MODELOS_FORA_DA_AUDITORIA.`,
    )
  }
})

test('toda situação das linhas do lote e da expedição tem nome na tela', () => {
  const recurso = readFileSync(doServidor('app/Http/Resources/AuditLogResource.php'), 'utf8')
  const situacoes = new Set([...recurso.matchAll(/\$this->item\('(\w+)'/g)].map(([, situacao]) => situacao))

  assert.deepEqual([...situacoes].sort(), ['alterou', 'incluiu', 'retirou'])
  for (const situacao of situacoes) {
    assert.ok(ROTULOS_DE_SITUACAO[situacao], `a situação "${situacao}" aparece sem nome na Auditoria`)
  }
})

test('a exclusão mostra como o registro estava, no gênero do registro', () => {
  assert.equal(comoEstavaAoSerExcluido('Expedicao'), 'Como estava ao ser excluída')
  assert.equal(comoEstavaAoSerExcluido('MateriaPrima'), 'Como estava ao ser excluída')
  assert.equal(comoEstavaAoSerExcluido('Lote'), 'Como estava ao ser excluído')
  assert.equal(comoEstavaAoSerExcluido('Recebimento'), 'Como estava ao ser excluído')
})

test('os nomes da auditoria não repetem e não ficam em inglês', () => {
  const nomes = Object.values(ROTULOS_DE_ENTIDADE)
  assert.equal(new Set(nomes).size, nomes.length)
  assert.equal(ROTULOS_DE_ENTIDADE.User, 'Usuário')
  assert.equal(ROTULOS_DE_ENTIDADE.Expedicao, 'Expedição')
})
