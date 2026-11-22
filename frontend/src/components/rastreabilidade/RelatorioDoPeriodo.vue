<script setup>
import { computed, reactive, ref } from 'vue'

import { buscarProdutos } from '@/api/busca'
import { rastreabilidadeApi } from '@/api/rastreabilidade'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import { mensagemDeErroEmArquivo, salvarArquivo } from '@/composables/useDownload'
import { formatarData } from '@/composables/useFormatacao'
import { intervaloDoPeriodo } from '@/composables/usePeriodoDoRelatorio'
import { LIMITES } from '@/limites'

const OPCOES_DE_PERIODO = [
  { valor: 'hoje', rotulo: 'Hoje' },
  { valor: 'semana', rotulo: 'Esta semana' },
  { valor: 'mes', rotulo: 'Este mês' },
  { valor: 'mes_passado', rotulo: 'Mês passado' },
  { valor: 'outro', rotulo: 'Outro período' },
]

const produtosDoFiltro = buscarProdutos()

const filtros = reactive({ periodo: 'mes', data_inicio: '', data_fim: '', produto_id: '' })
const gerando = ref(false)
const erro = ref('')

const outroPeriodo = computed(() => filtros.periodo === 'outro')

const intervalo = computed(() =>
  outroPeriodo.value
    ? { data_inicio: filtros.data_inicio, data_fim: filtros.data_fim }
    : intervaloDoPeriodo(filtros.periodo, LIMITES.HOJE),
)

const datasDoPeriodo = computed(() => {
  if (outroPeriodo.value) return ''
  const { data_inicio: inicio, data_fim: fim } = intervalo.value
  return inicio === fim ? formatarData(inicio) : `De ${formatarData(inicio)} a ${formatarData(fim)}`
})

async function gerar() {
  erro.value = ''
  const { data_inicio: inicio, data_fim: fim } = intervalo.value

  if (!inicio || !fim) {
    erro.value = 'Preencha as duas datas do período, em De e Até.'
    return
  }

  gerando.value = true
  try {
    const arquivo = await rastreabilidadeApi.pdfDoPeriodo({
      data_inicio: inicio,
      data_fim: fim,
      produto_id: filtros.produto_id || undefined,
    })
    salvarArquivo(arquivo, `rastreabilidade-${inicio}-a-${fim}.pdf`)
  } catch (e) {
    erro.value = await mensagemDeErroEmArquivo(e, 'Não foi possível gerar o relatório agora.')
  } finally {
    gerando.value = false
  }
}
</script>

<template>
  <div class="pilha">
    <h2>Relatório do período</h2>
    <p class="texto-secundario">
      Um PDF em tabelas com a matéria-prima que entrou, a produção e a expedição de cada produto
      e a origem e o destino de cada lote do período. Não traz valores em dinheiro.
    </p>
  </div>
  <form class="relatorio" novalidate @submit.prevent="gerar">
    <CampoSelecao v-model="filtros.periodo" rotulo="Período" :opcoes="OPCOES_DE_PERIODO" :ajuda="datasDoPeriodo" />
    <template v-if="outroPeriodo">
      <CampoTexto
        v-model="filtros.data_inicio"
        rotulo="De"
        tipo="date"
        obrigatorio
        :minimo="LIMITES.DATA_MINIMA"
        :maximo="LIMITES.HOJE"
      />
      <CampoTexto
        v-model="filtros.data_fim"
        rotulo="Até"
        tipo="date"
        obrigatorio
        :minimo="filtros.data_inicio || LIMITES.DATA_MINIMA"
        :maximo="LIMITES.HOJE"
      />
    </template>
    <CampoBusca v-model="filtros.produto_id" rotulo="Produto" opcao-todos="Todos" :buscar="produtosDoFiltro" />
    <div class="relatorio__acao">
      <button class="botao botao--primario" type="submit" :disabled="gerando" :aria-busy="gerando">
        {{ gerando ? 'Gerando o relatório…' : 'Gerar PDF' }}
      </button>
    </div>
  </form>
  <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
</template>

<style scoped>
.relatorio {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  align-items: start;
}

.relatorio__acao .botao {
  margin-top: 1.55rem;
}

@media (max-width: 768px) {
  .relatorio__acao .botao {
    margin-top: 0;
  }

  .relatorio__acao .botao {
    width: 100%;
  }
}
</style>
