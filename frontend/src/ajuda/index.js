import { GLOSSARIO } from './glossario.js'
import { PASSO_A_PASSO } from './passo-a-passo.js'
import { PERGUNTAS } from './perguntas.js'
import { PRIMEIROS_PASSOS } from './primeiros-passos.js'

export const PARTES = [
  {
    id: 'primeiros-passos',
    titulo: 'Primeiros passos',
    descricao: 'O que o sistema faz e por onde começar.',
    topicos: PRIMEIROS_PASSOS,
  },
  {
    id: 'passo-a-passo',
    titulo: 'Passo a passo',
    descricao: 'Como fazer cada tarefa, com os nomes que aparecem na tela.',
    topicos: PASSO_A_PASSO,
  },
  {
    id: 'perguntas',
    titulo: 'Perguntas frequentes',
    descricao: 'Respostas curtas para as dúvidas mais comuns.',
    topicos: PERGUNTAS,
  },
  {
    id: 'glossario',
    titulo: 'Glossário',
    descricao: 'O que quer dizer cada termo do sistema.',
    topicos: GLOSSARIO,
  },
]

export const TOPICOS = PARTES.flatMap((parte) => parte.topicos.map((topico) => ({ ...topico, parte: parte.id })))

export function podeVer(topico, pode) {
  if (topico.semPermissao) return !pode(topico.semPermissao)
  if (topico.permissao === null) return true
  return [].concat(topico.permissao).some((permissao) => pode(permissao))
}

export function topicosVisiveis(pode) {
  return TOPICOS.filter((topico) => podeVer(topico, pode))
}

export function partesVisiveis(pode) {
  const visiveis = topicosVisiveis(pode)
  return PARTES.map((parte) => ({
    id: parte.id,
    titulo: parte.titulo,
    descricao: parte.descricao,
    topicos: visiveis.filter((topico) => topico.parte === parte.id),
  })).filter((parte) => parte.topicos.length > 0)
}
