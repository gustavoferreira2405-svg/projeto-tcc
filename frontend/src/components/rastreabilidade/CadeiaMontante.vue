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
              <div class="linha__larga">
                <dt>Procedência</dt>
                <dd>{{ origem.procedencia }}</dd>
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
              {{ grupo.cliente?.contato }}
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
.ficha {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-5);
}

.ficha__lote {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--espaco-2);
}

.ficha__produto {
  font-size: var(--tipo-subtitulo);
  font-weight: 600;
}

.ficha__saldo {
  padding: var(--espaco-1) var(--espaco-3);
  border: 1px solid #efc88f;
  border-radius: 3px;
  background: var(--laranja-100);
  font-size: var(--tipo-compacto);
}

.ficha__saldo--zerado {
  border-color: var(--cinza-300);
  background: var(--cinza-100);
}

.cadeia {
  display: flex;
  flex-direction: column;
  margin: 0;
  padding: 0;
  list-style: none;
}

.marco {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: var(--espaco-3);
  padding: 0 0 var(--espaco-6) var(--espaco-6);
}

.marco::before {
  content: '';
  position: absolute;
  top: 0.3rem;
  left: 0.3rem;
  width: 0.9rem;
  height: 0.9rem;
  border: 3px solid var(--verde-700);
  border-radius: 50%;
  background: var(--branco);
  z-index: 1;
}

.marco::after {
  content: '';
  position: absolute;
  top: 1.2rem;
  bottom: 0;
  left: calc(0.75rem - 1px);
  width: 2px;
  background: var(--verde-700);
  opacity: 0.4;
}

.marco:last-child {
  padding-bottom: 0;
}

.marco:last-child::after {
  display: none;
}

.marco__titulo {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: var(--espaco-2);
  font-size: var(--tipo-subtitulo);
}

.marco__apoio {
  font-size: var(--tipo-rotulo);
  font-weight: 400;
  color: var(--cinza-500);
}

.linhas {
  display: flex;
  flex-direction: column;
  margin: 0;
  padding: 0;
  list-style: none;
  border-top: 1px solid var(--borda);
}

.linha {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-2);
  padding: var(--espaco-4) 0;
  border-bottom: 1px solid var(--borda);
}

.linha__principal {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: var(--espaco-2) var(--espaco-3);
}

.marca-principal {
  padding: 0 var(--espaco-2);
  border: 1px solid var(--verde-700);
  border-radius: 3px;
  font-size: var(--tipo-mini);
  font-weight: 700;
  color: var(--verde-900);
}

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

.linha__rodape {
  font-size: var(--tipo-rotulo);
  color: var(--cinza-700);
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

@media (max-width: 520px) {
  .marco {
    padding-left: var(--espaco-5);
  }

  .marco::before {
    left: 0.1rem;
  }

  .marco::after {
    left: calc(0.55rem - 1px);
  }
}
</style>
