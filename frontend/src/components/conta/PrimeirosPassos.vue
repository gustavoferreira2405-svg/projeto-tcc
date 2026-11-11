<script setup>
import { computed, onMounted, ref } from 'vue'

import { clientesApi, fornecedoresApi, materiasPrimasApi, produtosApi } from '@/api/cadastros'
import { recebimentosApi } from '@/api/estoque'
import { expedicoesApi } from '@/api/expedicoes'
import { lotesApi } from '@/api/lotes'

const emit = defineEmits(['concluido'])

const totais = ref(null)

const passos = computed(() => {
  if (!totais.value) return []
  const t = totais.value
  return [
    {
      chave: 'produtos',
      titulo: 'Cadastre os produtos',
      texto: 'O que a agroindústria fabrica, como "Polpa de manga".',
      rota: { name: 'cadastros.produtos' },
      feito: t.produtos > 0,
    },
    {
      chave: 'materias',
      titulo: 'Cadastre as matérias-primas',
      texto: 'A fruta, o leite, os insumos e a embalagem que entram na produção.',
      rota: { name: 'cadastros.materias-primas' },
      feito: t.materias > 0,
    },
    {
      chave: 'fornecedores',
      titulo: 'Cadastre os fornecedores',
      texto: 'De quem vem a matéria-prima. É o primeiro elo da rastreabilidade.',
      rota: { name: 'cadastros.fornecedores' },
      feito: t.fornecedores > 0,
    },
    {
      chave: 'recebimentos',
      titulo: 'Registre um recebimento',
      texto: 'O recebimento da matéria-prima, com o lote do fornecedor e o preço pago.',
      rota: { name: 'recebimentos' },
      feito: t.recebimentos > 0,
    },
    {
      chave: 'lotes',
      titulo: 'Registre um lote de produção',
      texto: 'Daqui saem estoque, custo e indicadores, sem nenhum outro lançamento.',
      rota: { name: 'lotes.novo' },
      feito: t.lotes > 0,
    },
    {
      chave: 'expedicoes',
      titulo: 'Registre uma expedição',
      texto: 'Para qual cliente o lote foi. Fecha a rastreabilidade até o destino.',
      rota: t.clientes > 0 ? { name: 'expedicoes.nova' } : { name: 'cadastros.clientes' },
      feito: t.expedicoes > 0,
    },
  ]
})

const feitos = computed(() => passos.value.filter((p) => p.feito).length)
const proximo = computed(() => passos.value.find((p) => !p.feito))

async function contar(api, params = {}) {
  const resposta = await api.listar({ por_pagina: 1, ...params })
  return resposta.meta?.total ?? resposta.data?.length ?? 0
}

onMounted(async () => {
  try {
    const [produtos, materias, fornecedores, recebimentos, lotes, clientes, expedicoes] = await Promise.all([
      contar(produtosApi),
      contar(materiasPrimasApi),
      contar(fornecedoresApi),
      contar(recebimentosApi),
      contar(lotesApi),
      contar(clientesApi),
      contar(expedicoesApi),
    ])
    totais.value = { produtos, materias, fornecedores, recebimentos, lotes, clientes, expedicoes }
    if (!proximo.value) emit('concluido')
  } catch {
    totais.value = null
  }
})
</script>

<template>
  <section v-if="totais && proximo" class="cartao primeiros-passos" aria-labelledby="primeiros-passos-titulo">
    <div class="cartao__corpo pilha pilha--sm">
      <div class="topo">
        <div class="pilha">
          <h2 id="primeiros-passos-titulo">Primeiros passos</h2>
          <p class="texto-secundario">
            Seis passos para a conta começar a produzir indicadores. {{ feitos }} de {{ passos.length }} concluídos.
          </p>
        </div>
        <RouterLink class="botao botao--primario" :to="proximo.rota">{{ proximo.titulo }}</RouterLink>
      </div>
      <div class="barra" role="progressbar" :aria-valuenow="feitos" aria-valuemin="0" :aria-valuemax="passos.length" aria-label="Passos concluídos">
        <span class="barra__preenchida" :style="{ width: `${(feitos / passos.length) * 100}%` }" />
      </div>
      <ol class="passos">
        <li v-for="(passo, i) in passos" :key="passo.chave" class="passo" :class="{ 'passo--feito': passo.feito, 'passo--proximo': passo === proximo }">
          <span class="passo__marca" aria-hidden="true">{{ passo.feito ? '✓' : i + 1 }}</span>
          <span class="passo__texto">
            <RouterLink v-if="!passo.feito" :to="passo.rota" class="passo__titulo">{{ passo.titulo }}</RouterLink>
            <span v-else class="passo__titulo">{{ passo.titulo }}</span>
            <span class="apenas-leitor">{{ passo.feito ? '(concluído)' : '(pendente)' }}</span>
            <span class="passo__apoio">{{ passo.texto }}</span>
          </span>
        </li>
      </ol>
      <RouterLink class="primeiros-passos__ajuda" :to="{ name: 'ajuda', params: { topico: 'conta-nova' } }">
        Ver os primeiros passos na central de ajuda
      </RouterLink>
    </div>
  </section>
</template>

<style scoped>
.primeiros-passos {
  border-color: var(--verde-200);
}

.primeiros-passos__ajuda {
  align-self: flex-start;
  font-weight: 600;
}

@media (max-width: 720px) {
  .primeiros-passos__ajuda {
    display: inline-flex;
    align-items: center;
    min-height: var(--alvo);
  }
}

.topo {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
}

.passos {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 0.75rem;
  margin: 0.5rem 0 0;
  padding: 0;
  list-style: none;
}

.passo {
  display: flex;
  gap: 0.75rem;
  padding: 0.85rem;
  border: 1px solid var(--borda);
  border-radius: var(--raio);
}

.passo--proximo {
  border-color: var(--verde-500);
  box-shadow: inset 3px 0 0 var(--verde-500);
}

.passo__marca {
  display: inline-grid;
  place-items: center;
  width: 1.6rem;
  height: 1.6rem;
  flex-shrink: 0;
  border-radius: 50%;
  background: var(--cinza-100);
  font-size: var(--tipo-meta);
  font-weight: 700;
  color: var(--cinza-700);
}

.passo--feito .passo__marca {
  background: var(--verde-100);
  color: var(--verde-700);
}

.passo__texto {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.passo__titulo {
  font-weight: 600;
}

.passo--feito .passo__titulo {
  color: var(--cinza-500);
}

.passo__apoio {
  font-size: var(--tipo-rotulo);
  color: var(--cinza-500);
}
</style>
