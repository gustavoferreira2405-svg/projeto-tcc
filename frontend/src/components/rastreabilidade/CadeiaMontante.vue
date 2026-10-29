<script setup>
import { computed } from 'vue'

import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'

const props = defineProps({
  percurso: { type: Object, required: true },
})

const emit = defineEmits(['ver-jusante', 'ver-cliente'])

const saldo = computed(() => Number(props.percurso.resumo?.saldo_produto ?? 0))
const unidade = computed(() => props.percurso.lote.unidade_medida)

const clientes = computed(() => {
  const grupos = new Map()
  for (const destino of props.percurso.destinos ?? []) {
    const chave = destino.cliente?.id ?? `sem-${destino.expedicao_id}`
    if (!grupos.has(chave)) grupos.set(chave, { cliente: destino.cliente, entregas: [] })
    grupos.get(chave).entregas.push(destino)
  }
  return [...grupos.values()]
})

const plural = (n, um, varios) => `${n} ${n === 1 ? um : varios}`

function procedenciaSemFornecedor(origem) {
  const procedencia = (origem.procedencia ?? '').trim()
  const fornecedor = (origem.fornecedor?.nome ?? '').trim()
  if (!fornecedor || !procedencia.startsWith(fornecedor)) return procedencia
  return procedencia.slice(fornecedor.length).replace(/^[\s\-–,]+/, '')
}
</script>

<template>
  <div class="ficha">
    <div class="ficha__lote">
      <EtiquetaLote :codigo="percurso.lote.codigo_lote" :lote-id="percurso.lote.id" grande />
      <p class="ficha__produto">
        {{ percurso.lote.produto.nome }},
        <span class="numero">{{ formatarQuantidade(percurso.lote.quantidade_produzida, unidade) }}</span>
      </p>
      <p class="texto-secundario">
        Fabricado em <span class="numero">{{ formatarData(percurso.lote.data_fabricacao) }}</span>, validade
        <span class="numero">{{ formatarData(percurso.lote.data_validade) }}</span>, registrado por
        {{ percurso.lote.registrado_por ?? 'não informado' }}.
      </p>
      <p class="ficha__saldo" :class="{ 'ficha__saldo--zerado': saldo <= 0 }">
        <template v-if="saldo > 0">
          Ainda na agroindústria:
          <strong class="numero">{{ formatarQuantidade(saldo, unidade) }}</strong>
        </template>
        <template v-else>Lote totalmente expedido</template>
      </p>
    </div>

    <ol class="cadeia">
      <li class="marco" aria-labelledby="marco-origem">
        <h3 id="marco-origem" class="marco__titulo">
          Origem <span class="marco__apoio">matéria-prima que entrou no lote</span>
        </h3>
        <ul class="linhas">
          <li v-for="origem in percurso.origens" :key="origem.id" class="linha">
            <div class="linha__principal">
              <strong>{{ origem.materia_prima.nome }}</strong>
              <span v-if="origem.principal" class="marca-principal">principal</span>
            </div>
            <dl class="linha__dados">
              <div>
                <dt>Recebimento</dt>
                <dd class="numero">{{ origem.recebimento_codigo }}</dd>
              </div>
              <div>
                <dt>Lote do fornecedor</dt>
                <dd><EtiquetaLote :codigo="origem.lote_mp" origem /></dd>
              </div>
              <div>
                <dt>Usado neste lote</dt>
                <dd class="numero">
                  {{ formatarQuantidade(origem.quantidade_utilizada, origem.materia_prima.unidade_medida) }}
                </dd>
              </div>
              <div class="linha__larga">
                <dt>Fornecedor</dt>
                <dd>
                  {{ origem.fornecedor?.nome ?? 'Não informado' }}
                  <span v-if="origem.fornecedor?.documento" class="texto-secundario numero">
                    {{ origem.fornecedor.documento }}
                  </span>
                </dd>
              </div>
              <div v-if="procedenciaSemFornecedor(origem)" class="linha__larga">
                <dt>Procedência</dt>
                <dd>{{ procedenciaSemFornecedor(origem) }}</dd>
              </div>
              <div>
                <dt>Nota de compra</dt>
                <dd v-if="origem.documento_fiscal" class="numero">{{ origem.documento_fiscal }}</dd>
                <dd v-else class="texto-secundario">Não informada</dd>
              </div>
            </dl>
            <p v-if="origem.outros_lotes_afetados > 0" class="linha__rodape">
              Também usado em {{ plural(origem.outros_lotes_afetados, 'outro lote', 'outros lotes') }}.
              <button
                class="botao-link"
                type="button"
                @click="emit('ver-jusante', { materiaPrimaId: origem.materia_prima.id, loteMp: origem.lote_mp })"
              >
                Ver o recall desta origem
              </button>
            </p>
          </li>
        </ul>
      </li>

      <li class="marco" aria-labelledby="marco-producao">
        <h3 id="marco-producao" class="marco__titulo">
          Produção <span class="marco__apoio">o lote consultado</span>
        </h3>
        <p>
          <span class="numero">{{ formatarQuantidade(percurso.lote.quantidade_produzida, unidade) }}</span>
          de {{ percurso.lote.produto.nome }} em
          <span class="numero">{{ formatarData(percurso.lote.data_fabricacao) }}</span>, a partir de
          {{ plural(percurso.origens.length, 'lote de matéria-prima', 'lotes de matéria-prima') }}.
        </p>
      </li>

      <li class="marco" aria-labelledby="marco-destino">
        <h3 id="marco-destino" class="marco__titulo">
          Destino <span class="marco__apoio">quem recebeu este lote</span>
        </h3>

        <p v-if="!clientes.length" class="vazio">
          Nenhuma expedição registrada. O lote inteiro ainda está na agroindústria.
        </p>

        <ul v-else class="linhas">
          <li v-for="grupo in clientes" :key="grupo.cliente?.id ?? grupo.entregas[0].expedicao_id" class="linha">
            <div class="linha__principal">
              <strong>{{ grupo.cliente?.nome ?? 'Cliente não informado' }}</strong>
              <span v-if="grupo.cliente?.localidade" class="texto-secundario">{{ grupo.cliente.localidade }}</span>
            </div>
            <p v-if="grupo.cliente?.contato || grupo.cliente?.documento" class="texto-secundario">
              {{ grupo.cliente?.contato }}<template v-if="grupo.cliente?.contato && grupo.cliente?.documento">, </template>
              <span v-if="grupo.cliente?.documento" class="numero">{{ grupo.cliente.documento }}</span>
            </p>
            <table class="entregas">
              <caption class="apenas-leitor">Entregas para {{ grupo.cliente?.nome }}</caption>
              <thead>
                <tr>
                  <th scope="col">Data</th>
                  <th scope="col">Nota fiscal</th>
                  <th scope="col" class="direita">Quantidade</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="entrega in grupo.entregas" :key="entrega.expedicao_id">
                  <td class="numero">{{ formatarData(entrega.data_expedicao) }}</td>
                  <td class="numero">{{ entrega.documento_fiscal || 'sem nota' }}</td>
                  <td class="direita numero">{{ formatarQuantidade(entrega.quantidade, unidade) }}</td>
                </tr>
              </tbody>
            </table>
            <p v-if="grupo.cliente" class="linha__rodape">
              <button class="botao-link" type="button" @click="emit('ver-cliente', grupo.cliente.id)">
                Outros lotes deste cliente
              </button>
            </p>
          </li>
        </ul>
      </li>
    </ol>
  </div>
</template>

<style scoped>
.linha__dados {
  display: grid;
  grid-template-columns: minmax(10rem, auto) minmax(8rem, auto) minmax(0, 2fr) minmax(0, 2fr);
  gap: var(--espaco-2) var(--espaco-5);
  margin: 0;
}

.linha__dados dt {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.linha__dados dd {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  margin: var(--espaco-1) 0 0;
  font-size: var(--tipo-compacto);
}

.entregas {
  width: 100%;
  max-width: 34rem;
  border-collapse: collapse;
  font-size: var(--tipo-compacto);
}

.entregas th {
  padding: var(--espaco-1) var(--espaco-3) var(--espaco-1) 0;
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
  text-align: left;
}

.entregas td {
  padding: var(--espaco-1) var(--espaco-3) var(--espaco-1) 0;
  border-top: 1px solid var(--cinza-100);
}

.entregas .direita {
  text-align: right;
}

.vazio {
  padding: var(--espaco-4);
  border: 1px dashed var(--cinza-300);
  border-radius: var(--raio-sm);
  color: var(--cinza-700);
}

@media (max-width: 900px) {
  .linha__dados {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .linha__larga {
    grid-column: 1 / -1;
  }
}

</style>
