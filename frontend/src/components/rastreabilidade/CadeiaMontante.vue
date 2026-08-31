<script setup>
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'

defineProps({
  percurso: { type: Object, required: true },
})

const emit = defineEmits(['ver-jusante'])
</script>

<template>
  <div class="pilha pilha--md">
    <!-- Ponto de partida: o produto acabado -->
    <div class="destino">
      <span class="destino__etiqueta">Produto acabado</span>
      <div class="destino__conteudo">
        <RouterLink
          class="destino__codigo numero"
          :to="{ name: 'lotes.detalhe', params: { id: percurso.lote.id } }"
        >
          {{ percurso.lote.codigo_lote }}
        </RouterLink>
        <p>
          {{ percurso.lote.produto.nome }} ·
          {{ formatarQuantidade(percurso.lote.quantidade_produzida, percurso.lote.unidade_medida) }}
        </p>
        <p class="texto-secundario">
          Fabricado em {{ formatarData(percurso.lote.data_fabricacao) }} ·
          Validade {{ formatarData(percurso.lote.data_validade) }} ·
          Registrado por {{ percurso.lote.registrado_por ?? '—' }}
        </p>
      </div>
    </div>

    <p class="seta" aria-hidden="true">↑ veio de</p>

    <!-- Origens: uma por matéria-prima consumida -->
    <ul class="origens">
      <li
        v-for="origem in percurso.origens"
        :key="origem.id"
        class="origem"
        :class="{ 'origem--principal': origem.principal }"
      >
        <div class="origem__cabecalho">
          <h3>{{ origem.materia_prima.nome }}</h3>
          <span v-if="origem.principal" class="etiqueta">principal</span>
        </div>

        <dl class="origem__dados">
          <div>
            <dt>Lote de origem</dt>
            <dd class="numero">{{ origem.lote_mp }}</dd>
          </div>
          <div>
            <dt>Quantidade usada</dt>
            <dd class="numero">
              {{ formatarQuantidade(origem.quantidade_utilizada, origem.materia_prima.unidade_medida) }}
            </dd>
          </div>
          <div class="origem__larga">
            <dt>Procedência</dt>
            <dd>{{ origem.procedencia }}</dd>
          </div>
          <div class="origem__larga">
            <dt>Fornecedor</dt>
            <dd>
              <template v-if="origem.fornecedor">
                {{ origem.fornecedor.nome }}
                <span v-if="origem.fornecedor.documento" class="texto-secundario">
                  · {{ origem.fornecedor.documento }}
                </span>
                <span v-if="origem.fornecedor.contato" class="texto-secundario">
                  · {{ origem.fornecedor.contato }}
                </span>
              </template>
              <template v-else>Não informado</template>
            </dd>
          </div>
        </dl>

        <!-- Ponte para o sentido oposto: o alcance de um eventual recall -->
        <p v-if="origem.outros_lotes_afetados > 0" class="alcance">
          Esta mesma origem foi usada em
          <strong>{{ origem.outros_lotes_afetados }}</strong>
          {{ origem.outros_lotes_afetados === 1 ? 'outro lote' : 'outros lotes' }} de produção.
          <button
            class="botao-link"
            type="button"
            @click="emit('ver-jusante', { materiaPrimaId: origem.materia_prima.id, loteMp: origem.lote_mp })"
          >
            Ver quais
          </button>
        </p>
        <p v-else class="texto-secundario alcance">
          Esta origem foi usada apenas neste lote.
        </p>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.destino {
  border: 2px solid var(--verde-700);
  border-radius: var(--raio);
  background: var(--verde-100);
  padding: 1rem 1.25rem;
}

.destino__etiqueta {
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--verde-700);
}

.destino__conteudo {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  margin-top: 0.35rem;
}

.destino__codigo {
  font-size: 1.4rem;
  font-weight: 700;
  letter-spacing: 0.02em;
  color: var(--verde-900);
  text-decoration: none;
}

.destino__codigo:hover {
  text-decoration: underline;
}

.seta {
  text-align: center;
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--cinza-500);
}

.origens {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 1rem;
}

.origem {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  padding: 1rem;
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  background: var(--branco);
}

.origem--principal {
  border-color: var(--verde-500);
  border-width: 2px;
}

.origem__cabecalho {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.origem__cabecalho h3 {
  font-size: 1.05rem;
}

.origem__dados {
  margin: 0;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}

.origem__larga {
  grid-column: 1 / -1;
}

.origem__dados dt {
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
  color: var(--cinza-500);
}

.origem__dados dd {
  margin: 0.15rem 0 0;
  font-size: 0.9375rem;
}

.etiqueta {
  padding: 0.1rem 0.55rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 700;
  background: var(--verde-100);
  color: var(--verde-900);
}

.alcance {
  margin-top: auto;
  padding-top: 0.6rem;
  border-top: 1px solid var(--cinza-100);
  font-size: 0.875rem;
}

@media (max-width: 520px) {
  .origem__dados {
    grid-template-columns: 1fr;
  }
}
</style>
