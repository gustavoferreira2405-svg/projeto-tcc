import { describe, expect, it } from 'vitest'

import { mensagemDeErroEmArquivo } from '@/composables/useDownload'

const recusa = (corpo, status = 422) => ({ response: { status, data: new Blob([corpo], { type: 'application/json' }) } })

describe('mensagemDeErroEmArquivo', () => {
  it('mostra a mensagem que o servidor manda quando recusa um arquivo', async () => {
    const mensagem =
      'O resumo em PDF sai com até 300 lotes, e todo o histórico tem 301. Escolha um período em Produzidos de e Até e exporte de novo.'
    const corpo = JSON.stringify({ message: mensagem, errors: { periodo: [mensagem] } })

    expect(await mensagemDeErroEmArquivo(recusa(corpo), 'Não foi possível gerar o arquivo agora.')).toBe(mensagem)
  })

  it('usa o texto da tela quando a recusa não traz mensagem', async () => {
    expect(await mensagemDeErroEmArquivo(recusa('<html>erro</html>', 500), 'Não foi possível gerar o arquivo agora.')).toBe(
      'Não foi possível gerar o arquivo agora.',
    )
  })

  it('avisa quando não há conexão com o servidor', async () => {
    expect(await mensagemDeErroEmArquivo({ code: 'ERR_NETWORK' }, 'padrão')).toBe(
      'Sem conexão com o servidor. Verifique se a API está no ar.',
    )
  })
})
