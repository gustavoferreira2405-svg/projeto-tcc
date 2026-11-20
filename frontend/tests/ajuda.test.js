import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

import { CAMPOS_COM_CONDICAO, PARTES, TOPICOS, podeVer, textoDoItem, topicosVisiveis } from '../src/ajuda/index.js'
import {
  ACOES_DOS_NIVEIS,
  NIVEIS_DA_TABELA,
  celulaDaForma,
  formaPermitida,
  oQueVocePodeFazer,
} from '../src/ajuda/niveis.js'
import { textosEmNegrito } from '../src/ajuda/texto.js'
import { NIVEIS, matriz, podeComo, todasAsPermissoes } from './apoio/matriz.js'
import { PERMISSOES_DOS_NIVEIS } from './apoio/permissoesDosNiveis.js'
import { rotaDoRoteador } from './apoio/rotas.js'

const PARA_TODOS = [
  'o-que-o-sistema-faz',
  'tres-registros',
  'niveis-de-acesso',
  'trocar-senha',
  'entrar-de-novo',
  'esqueci-a-senha',
  'nao-consigo-entrar',
]

const TEXTOS_COM_NUMERO = [
  { padrao: /^Imprimir etiquetas \(\d+\)$/, naTela: 'Imprimir etiquetas (' },
  { padrao: /^Lote \d+$/, naTela: 'Lote ${indice + 1}' },
]

const visiveisPara = (nivel) => new Set(topicosVisiveis(podeComo(nivel)).map((topico) => topico.id))

const guias = TOPICOS.filter((topico) => topico.parte === 'passo-a-passo').map((topico) => topico.id)

const textosDoTopico = (topico) =>
  [
    ...(topico.paragrafos ?? []).map(textoDoItem),
    topico.objetivo,
    ...(topico.passos ?? []).map(textoDoItem),
    ...[].concat(topico.resposta ?? []).map(textoDoItem),
    topico.definicao,
  ].filter(Boolean)

const itensComCondicao = (topico) =>
  CAMPOS_COM_CONDICAO.flatMap((campo) => topico[campo] ?? []).filter((item) => typeof item !== 'string')

const lerDoServidor = (caminho) => readFileSync(new URL(`../../backend/${caminho}`, import.meta.url), 'utf8')

const frases = (texto) => texto.split(/(?<=[.!?])\s+/).filter(Boolean).length

function arquivosVue(pasta) {
  return readdirSync(pasta, { withFileTypes: true }).flatMap((item) => {
    const caminho = join(pasta, item.name)
    if (item.isDirectory()) return arquivosVue(caminho)
    return item.name.endsWith('.vue') ? [caminho] : []
  })
}

const pastaDasTelas = fileURLToPath(new URL('../src/', import.meta.url))
const textoDasTelas = [
  ...arquivosVue(pastaDasTelas),
  join(pastaDasTelas, 'navegacao.js'),
  join(pastaDasTelas, 'composables', 'useFiltroDeProduto.js'),
]
  .map((arquivo) => readFileSync(arquivo, 'utf8'))
  .join('\n')

test('as quatro partes, na ordem, e cada tópico numa delas', () => {
  assert.deepEqual(
    PARTES.map((parte) => parte.id),
    ['primeiros-passos', 'passo-a-passo', 'perguntas', 'glossario'],
  )
  for (const topico of TOPICOS) {
    assert.ok(PARTES.some((parte) => parte.id === topico.parte), `${topico.id} sem parte`)
  }
})

test('os endereços dos tópicos não se repetem e são válidos', () => {
  const ids = TOPICOS.map((topico) => topico.id)
  assert.equal(new Set(ids).size, ids.length, 'há endereço repetido')
  for (const id of ids) {
    assert.match(id, /^[a-z0-9]+(?:-[a-z0-9]+)*$/, `endereço inválido: ${id}`)
  }
})

test('relacionados e "se não der certo" apontam para tópicos que existem', () => {
  const ids = new Set(TOPICOS.map((topico) => topico.id))
  for (const topico of TOPICOS) {
    for (const ligado of [...(topico.relacionados ?? []), ...(topico.seNaoDerCerto ?? [])]) {
      assert.ok(ids.has(ligado), `${topico.id} aponta para ${ligado}, que não existe`)
      assert.notEqual(ligado, topico.id, `${topico.id} aponta para ele mesmo`)
    }
  }
})

test('toda permissão e toda permissão que esconde existem na matriz', () => {
  for (const topico of TOPICOS) {
    for (const item of [topico, ...itensComCondicao(topico)]) {
      for (const permissao of [...[].concat(item.permissao ?? []), ...[].concat(item.semPermissao ?? [])]) {
        assert.ok(todasAsPermissoes.has(permissao), `${topico.id} usa ${permissao}, que não está na matriz`)
      }
    }
  }
})

test('cada parágrafo ou passo com condição diz quem o lê', () => {
  for (const topico of TOPICOS) {
    for (const item of itensComCondicao(topico)) {
      assert.ok(item.texto, `${topico.id}: item com condição sem texto`)
      assert.ok(item.permissao || item.semPermissao, `${topico.id}: "${item.texto}" não diz quem o lê`)
    }
  }
})

test('só os sete tópicos gerais ficam sem permissão', () => {
  for (const topico of TOPICOS) {
    const declarou = 'semPermissao' in topico || topico.permissao !== undefined
    assert.ok(declarou, `${topico.id} não diz qual permissão o mostra`)
  }
  assert.deepEqual(
    TOPICOS.filter((topico) => topico.permissao === null).map((topico) => topico.id).sort(),
    [...PARA_TODOS].sort(),
  )
})

test('a permissão em lista basta uma; a que esconde vale para quem não a tem', () => {
  assert.equal(podeVer({ permissao: ['a', 'b'] }, (permissao) => permissao === 'b'), true)
  assert.equal(podeVer({ permissao: ['a', 'b'] }, () => false), false)
  assert.equal(podeVer({ permissao: null }, () => false), true)
  assert.equal(podeVer({ semPermissao: 'a' }, (permissao) => permissao === 'a'), false)
  assert.equal(podeVer({ semPermissao: 'a' }, () => false), true)
  assert.equal(podeVer({ semPermissao: ['a', 'b'] }, (permissao) => permissao === 'b'), false)
  assert.equal(podeVer({ semPermissao: ['a', 'b'] }, () => false), true)
})

test('para cada nível, o botão Abrir leva a uma tela que existe e que o nível pode abrir', () => {
  for (const nivel of NIVEIS) {
    for (const topico of topicosVisiveis(podeComo(nivel)).filter((topico) => topico.tela)) {
      const rota = rotaDoRoteador(topico.tela)
      assert.ok(rota, `${topico.id} abre ${topico.tela}, que não existe no roteador`)
      assert.ok(
        !rota.permissao || matriz[nivel].has(rota.permissao),
        `${nivel} vê ${topico.id}, mas não pode abrir ${topico.tela}`,
      )
    }
  }
})

test('o funcionário não vê os guias de cadastrar, excluir, custo, painel, auditoria, usuários e dados da empresa', () => {
  const visiveis = visiveisPara('funcionario')
  for (const id of [
    'cadastrar',
    'excluir-registro',
    'consultar-custo',
    'ler-painel',
    'consultar-auditoria',
    'gerenciar-usuarios',
    'dados-da-empresa',
  ]) {
    assert.ok(!visiveis.has(id), `o funcionário vê ${id}`)
  }
})

test('o gerente não vê os guias de usuários e dados da empresa', () => {
  const visiveis = visiveisPara('gerente')
  assert.ok(!visiveis.has('gerenciar-usuarios'))
  assert.ok(!visiveis.has('dados-da-empresa'))
  assert.deepEqual(
    guias.filter((id) => !visiveis.has(id)),
    ['gerenciar-usuarios', 'dados-da-empresa'],
  )
})

test('o administrador vê todos os guias', () => {
  const visiveis = visiveisPara('administrador')
  assert.deepEqual(
    guias.filter((id) => !visiveis.has(id)),
    [],
  )
})

test('as perguntas de "por que não vejo" aparecem só para quem não tem a permissão', () => {
  for (const topico of TOPICOS.filter((topico) => topico.semPermissao)) {
    for (const nivel of NIVEIS) {
      assert.equal(
        visiveisPara(nivel).has(topico.id),
        ![].concat(topico.semPermissao).some((permissao) => matriz[nivel].has(permissao)),
        `${topico.id} para ${nivel}`,
      )
    }
  }
  const quemVe = (id) => NIVEIS.filter((nivel) => visiveisPara(nivel).has(id))
  assert.deepEqual(quemVe('valores-em-dinheiro'), ['funcionario'])
  assert.deepEqual(quemVe('por-que-nao-vejo-o-painel'), ['funcionario'])
  assert.deepEqual(quemVe('por-que-nao-consigo-excluir'), ['funcionario'])
  assert.deepEqual(quemVe('por-que-nao-vejo-usuarios'), ['funcionario', 'gerente'])
  assert.deepEqual(quemVe('corrigir-registro-de-ontem'), ['funcionario'])
  assert.deepEqual(quemVe('cliente-fora-da-lista'), ['funcionario'])
  assert.deepEqual(quemVe('cliente-fora-da-lista-cadastrar'), ['gerente', 'administrador'])
  assert.deepEqual(quemVe('materia-prima-ou-fornecedor-fora-da-lista'), ['funcionario'])
  assert.deepEqual(quemVe('materia-prima-ou-fornecedor-fora-da-lista-cadastrar'), ['gerente', 'administrador'])
})

test('todo texto em negrito existe na tela', () => {
  for (const topico of TOPICOS) {
    for (const texto of textosDoTopico(topico)) {
      assert.equal((texto.match(/\*/g) ?? []).length % 2, 0, `${topico.id}: asterisco sem par em "${texto}"`)
      for (const negrito of textosEmNegrito(texto)) {
        const comNumero = TEXTOS_COM_NUMERO.find((regra) => regra.padrao.test(negrito))
        assert.ok(
          textoDasTelas.includes(comNumero ? comNumero.naTela : negrito),
          `${topico.id}: "${negrito}" não está em nenhuma tela`,
        )
      }
    }
  }
})

test('guias de três a seis passos para cada nível, respostas de até quatro frases e termos de uma ou duas', () => {
  for (const nivel of NIVEIS) {
    for (const topico of topicosVisiveis(podeComo(nivel))) {
      if (topico.passos) {
        const total = topico.passos.length
        assert.ok(total >= 3 && total <= 6, `${topico.id}: ${total} passos para ${nivel}`)
      }
      if (topico.resposta) {
        const total = frases(topico.resposta.join(' '))
        assert.ok(total <= 4, `${topico.id}: resposta de ${total} frases para ${nivel}`)
      }
    }
  }
  for (const topico of TOPICOS) {
    if (topico.definicao) {
      assert.ok(frases(topico.definicao) <= 2, `${topico.id}: definição longa`)
    }
  }
})

test('o glossário fica em ordem alfabética', () => {
  const titulos = TOPICOS.filter((topico) => topico.parte === 'glossario').map((topico) => topico.titulo)
  assert.deepEqual(titulos, [...titulos].sort((a, b) => a.localeCompare(b, 'pt-BR')))
})

test('os primeiros passos e todos os guias têm texto', () => {
  for (const topico of TOPICOS.filter((topico) => topico.parte === 'primeiros-passos')) {
    assert.ok(topico.paragrafos?.length, `${topico.id} sem texto`)
  }
  for (const topico of TOPICOS.filter((topico) => topico.parte === 'passo-a-passo')) {
    assert.ok(topico.objetivo, `${topico.id} sem objetivo`)
    assert.equal(frases(topico.objetivo), 1, `${topico.id}: o objetivo tem mais de uma frase`)
    assert.ok(topico.passos?.length, `${topico.id} sem passos`)
  }
})

test('"Se não der certo" leva a perguntas frequentes', () => {
  const perguntas = new Set(TOPICOS.filter((topico) => topico.parte === 'perguntas').map((topico) => topico.id))
  for (const topico of TOPICOS) {
    for (const ligado of topico.seNaoDerCerto ?? []) {
      assert.ok(perguntas.has(ligado), `${topico.id} manda para ${ligado}, que não é pergunta`)
    }
  }
})

test('cada nível lê só as frases da própria permissão', () => {
  const textoPara = (nivel, id, campo) =>
    topicosVisiveis(podeComo(nivel))
      .find((topico) => topico.id === id)
      [campo].join(' ')

  assert.match(textoPara('funcionario', 'tres-registros', 'paragrafos'), /não aparecem para o seu nível/)
  assert.doesNotMatch(textoPara('funcionario', 'tres-registros', 'paragrafos'), /preço pago nele/)
  assert.match(textoPara('gerente', 'tres-registros', 'paragrafos'), /preço pago nele/)
  assert.doesNotMatch(textoPara('gerente', 'tres-registros', 'paragrafos'), /não aparecem para o seu nível/)

  assert.match(textoPara('funcionario', 'corrigir-registro', 'passos'), /só o que registrou hoje/)
  assert.doesNotMatch(textoPara('administrador', 'corrigir-registro', 'passos'), /só o que registrou hoje/)
})

test('a tabela dos três níveis bate com a matriz', () => {
  assert.equal(NIVEIS_DA_TABELA.length, NIVEIS.length)
  for (const linha of ACOES_DOS_NIVEIS) {
    assert.equal(linha.niveis.length, NIVEIS.length, `${linha.acao}: uma célula por nível`)
    NIVEIS.forEach((nivel, indice) => {
      for (const forma of linha.formas) {
        const tem = forma.precisa.filter((permissao) => matriz[nivel].has(permissao))
        assert.ok(
          tem.length === 0 || tem.length === forma.precisa.length,
          `${linha.acao}: ${nivel} tem só parte de ${forma.precisa.join(', ')}; divida a linha`,
        )
      }
      assert.equal(
        linha.niveis[indice],
        celulaDaForma(linha, formaPermitida(linha, podeComo(nivel))),
        `${linha.acao}, coluna ${NIVEIS_DA_TABELA[indice]}`,
      )
    })
  }
})

test('a tabela usa os nomes dos níveis e a regra da primeira tela do servidor', () => {
  const papel = lerDoServidor('app/Enums/Role.php')
  const rotulos = [...papel.matchAll(/self::(\w+) => '([^']+)'/g)]
  assert.deepEqual(
    rotulos.map(([, caso]) => caso.toLowerCase()),
    NIVEIS,
  )
  assert.deepEqual(
    rotulos.map(([, , rotulo]) => rotulo),
    NIVEIS_DA_TABELA,
  )
  assert.match(papel, /function telaInicial\(\): string\s*\{\s*return \$this->pode\('painel\.ver'\) \? 'painel' : 'inicio';/)

  const primeiraTela = ACOES_DOS_NIVEIS.find((linha) => linha.acao === 'Primeira tela ao entrar')
  assert.deepEqual(primeiraTela.formas, [{ precisa: ['painel.ver'], celula: 'Painel' }])
  assert.equal(primeiraTela.senao, 'Início')
})

test('"O que você pode fazer" segue a matriz de cada nível', () => {
  const doFuncionario = oQueVocePodeFazer(podeComo('funcionario'))
  assert.ok(doFuncionario.some((acao) => acao.startsWith('Corrigir o que você registrou hoje')))
  assert.ok(!doFuncionario.some((acao) => acao.startsWith('Excluir')))
  assert.ok(!doFuncionario.some((acao) => acao.startsWith('Ver o custo')))

  const doGerente = oQueVocePodeFazer(podeComo('gerente'))
  assert.ok(doGerente.includes('Corrigir qualquer recebimento, lote ou expedição.'))
  assert.ok(!doGerente.some((acao) => acao.startsWith('Corrigir o que você registrou hoje')))
  assert.ok(!doGerente.some((acao) => acao.startsWith('Criar usuários')))

  const comFrase = ACOES_DOS_NIVEIS.filter((linha) => linha.formas.some((forma) => forma.voce)).length
  assert.equal(oQueVocePodeFazer(podeComo('administrador')).length, comFrase)
})

test('o guia de impressão cita a folha de config/etiquetas.php', () => {
  const folha = lerDoServidor('config/etiquetas.php')
  const numero = (chave) => Number(new RegExp(`'${chave}' => ([0-9.]+)`).exec(folha)[1])
  const emTexto = (valor) => String(valor).replace('.', ',')
  const guia = textosDoTopico(TOPICOS.find((topico) => topico.id === 'imprimir-etiquetas')).join(' ')

  assert.match(guia, new RegExp(`${numero('colunas') * numero('linhas')} etiquetas`))
  assert.match(guia, new RegExp(`${numero('colunas')} colunas e ${numero('linhas')} linhas`))
  assert.ok(
    guia.includes(`${emTexto(numero('etiqueta_largura_mm'))} por ${emTexto(numero('etiqueta_altura_mm'))} mm`),
    'o tamanho da etiqueta no guia não bate com a configuração',
  )
})

test('todas as perguntas têm resposta e todos os termos têm definição', () => {
  for (const topico of TOPICOS.filter((topico) => topico.parte === 'perguntas')) {
    assert.ok([].concat(topico.resposta ?? []).length, `${topico.id} sem resposta`)
  }
  for (const topico of TOPICOS.filter((topico) => topico.parte === 'glossario')) {
    assert.ok(topico.definicao, `${topico.id} sem definição`)
  }
})

test('quantos tópicos cada nível vê, por parte', () => {
  const porParte = (nivel) =>
    Object.fromEntries(
      PARTES.map((parte) => [
        parte.id,
        topicosVisiveis(podeComo(nivel)).filter((topico) => topico.parte === parte.id).length,
      ]),
    )
  assert.deepEqual(porParte('funcionario'), { 'primeiros-passos': 3, 'passo-a-passo': 12, perguntas: 21, glossario: 18 })
  assert.deepEqual(porParte('gerente'), { 'primeiros-passos': 4, 'passo-a-passo': 17, perguntas: 22, glossario: 20 })
  assert.deepEqual(porParte('administrador'), { 'primeiros-passos': 4, 'passo-a-passo': 19, perguntas: 21, glossario: 20 })
})

const VALORES_CITADOS = [
  {
    arquivo: 'config/acesso.php',
    padrao: /env\('SESSAO_INATIVIDADE_MINUTOS', (\d+)\)/,
    topicos: ['entrar-de-novo'],
    texto: (valor) => `${valor} minutos sem uso`,
  },
  {
    arquivo: 'config/acesso.php',
    padrao: /env\('LOGIN_TENTATIVAS_POR_MINUTO', (\d+)\)/,
    topicos: ['nao-consigo-entrar'],
    texto: (valor) => `${valor} tentativas em um minuto`,
  },
  {
    arquivo: 'config/acesso.php',
    padrao: /env\('NFE_LEITURA_MINUTOS', (\d+)\)/,
    topicos: ['nota-nao-aceita'],
    texto: (valor) => `mais de ${valor} minutos`,
  },
  {
    arquivo: 'config/auth.php',
    padrao: /'expire' => (\d+)/,
    topicos: ['esqueci-a-senha'],
    telas: ['views/auth/EsqueciSenhaView.vue'],
    texto: (valor) => `vale por ${valor} minutos`,
  },
  {
    arquivo: 'app/Http/Requests/LeituraNfeRequest.php',
    padrao: /TAMANHO_MAXIMO_KB = (\d+)/,
    topicos: ['nota-nao-aceita'],
    texto: (valor) => `até ${valor / 1024} MB`,
  },
  {
    arquivo: 'app/Support/RegrasDeConta.php',
    padrao: /SENHA_MINIMA = (\d+)/,
    topicos: ['trocar-senha', 'gerenciar-usuarios'],
    telas: ['views/admin/UsuariosView.vue'],
    texto: (valor) => `${valor} caracteres`,
  },
  {
    arquivo: 'config/painel.php',
    padrao: /'lugares' => (\d+)/,
    topicos: ['ler-painel', 'cadastrar', 'produtos-em-outros', 'escolher-produtos-do-painel', 'limite-de-destaques', 'produto-em-destaque'],
    texto: (valor) => `${valor} lugares`,
  },
  {
    arquivo: 'config/painel.php',
    padrao: /'dias_do_que_saiu' => (\d+)/,
    topicos: ['cadastrar', 'limite-de-destaques'],
    texto: (valor) => `últimos ${valor} dias`,
  },
]

test('os números citados na ajuda batem com o servidor', () => {
  for (const { arquivo, padrao, topicos, telas = [], texto } of VALORES_CITADOS) {
    const valor = Number(padrao.exec(lerDoServidor(arquivo))?.[1])
    assert.ok(Number.isFinite(valor), `não achei o valor de ${padrao} em ${arquivo}`)
    for (const id of topicos) {
      const textoDoTopico = textosDoTopico(TOPICOS.find((topico) => topico.id === id)).join(' ')
      assert.ok(
        textoDoTopico.includes(texto(valor)),
        `${id} deveria dizer "${texto(valor)}", conforme ${arquivo}`,
      )
    }
    for (const tela of telas) {
      const fonte = readFileSync(new URL(`../src/${tela}`, import.meta.url), 'utf8')
      assert.ok(fonte.includes(texto(valor)), `${tela} deveria dizer "${texto(valor)}", conforme ${arquivo}`)
    }
  }

  const aviso = readFileSync(new URL('../src/components/conta/AvisoDeInatividade.vue', import.meta.url), 'utf8')
  assert.match(aviso, /const AVISO_ANTES_MS = 60 \* 1000/, 'o aviso de saída mudou; revise "um minuto antes" em entrar-de-novo')
})

test('o prazo de correção do funcionário continua sendo o próprio dia', () => {
  const aviso =
    'O padrão de CORRECAO_PRAZO_DIAS mudou. A central de ajuda diz que o funcionário corrige o que registrou "hoje": ' +
    'revise corrigir-registro, corrigir-registro-de-ontem, por-que-nao-consigo-excluir e a tabela de src/ajuda/niveis.js.'
  assert.match(lerDoServidor('config/acesso.php'), /env\('CORRECAO_PRAZO_DIAS', 0\)/, aviso)
  assert.match(lerDoServidor('.env.example'), /^CORRECAO_PRAZO_DIAS=0$/m, aviso)
})

test('as permissões que as specs de tela usam são as da matriz', () => {
  for (const nivel of NIVEIS) {
    assert.deepEqual([...PERMISSOES_DOS_NIVEIS[nivel]].sort(), [...matriz[nivel]].sort(), nivel)
  }
})
