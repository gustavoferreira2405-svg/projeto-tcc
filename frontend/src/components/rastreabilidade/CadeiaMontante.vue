<script setup>
import { computed } from 'vue'

import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'

const props = defineProps({
  percurso: { type: Object, required: true },
})

const emit = defineEmits(['ver-jusante', 'ver-cliente'])

const destinos = computed(() => props.percurso.destinos ?? [])
const saldo = computed(() => Number(props.percurso.resumo?.saldo_produto ?? 0))
</script>

<template>
  <div class="cadeia">
    <section class="etapa" aria-labelledby="etapa-origem">
      <h3 id="etapa-origem" class="etapa__titulo">
        <span class="etapa__marca" aria-hidden="true">1</span>
        Origem
        <span class="etapa__apoio">matéria-prima que entrou no lote</span>
      </h3>
      <ul class="cartoes">
        <li
          v-for="origem in percurso.origens"
          :key="origem.id"
          class="cartao-cadeia"
          :class="{ 'cartao-cadeia--destaque': origem.principal }"
        >
          <div class="cartao-cadeia__topo">
            <h4>{{ origem.materia_prima.nome }}</h4>
            <span v-if="origem.principal" class="etiqueta">principal</span>
          </div>
          <dl class="dados">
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
            <div class="dados__larga">
              <dt>Fornecedor</dt>
              <dd>
                <template v-if="origem.fornecedor">
                  {{ origem.fornecedor.nome }}
                  <span v-if="origem.fornecedor.documento" class="texto-secundario numero">
                    {{ origem.fornecedor.documento }}
                  </span>
                </template>
                <template v-else>Não informado</template>
              </dd>
            </div>
            <div class="dados__larga">
              <dt>Procedência</dt>
              <dd>{{ origem.procedencia }}</dd>
            </div>
          </dl>
          <p v-if="origem.outros_lotes_afetados > 0" class="rodape">
            Usada em mais {{ origem.outros_lotes_afetados }}
            {{ origem.outros_lotes_afetados === 1 ? 'lote' : 'lotes' }}.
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
    </section>

    <p class="seta" aria-hidden="true">↓</p>

    <section class="etapa" aria-labelledby="etapa-lote">
      <h3 id="etapa-lote" class="etapa__titulo">
        <span class="etapa__marca" aria-hidden="true">2</span>
        Produção
        <span class="etapa__apoio">o lote consultado</span>
      </h3>
      <div class="lote">
        <RouterLink class="lote__codigo numero" :to="{ name: 'lotes.detalhe', params: { id: percurso.lote.id } }">
          {{ percurso.lote.codigo_lote }}
        </RouterLink>
        <p class="lote__produto">
          {{ percurso.lote.produto.nome }},
          {{ formatarQuantidade(percurso.lote.quantidade_produzida, percurso.lote.unidade_medida) }}
        </p>
        <p class="texto-secundario">
          Fabricado em {{ formatarData(percurso.lote.data_fabricacao) }}, validade
          {{ formatarData(percurso.lote.data_validade) }}, registrado por
          {{ percurso.lote.registrado_por ?? '—' }}.
        </p>
      </div>
    </section>

    <p class="seta" aria-hidden="true">↓</p>

    <section class="etapa" aria-labelledby="etapa-destino">
      <h3 id="etapa-destino" class="etapa__titulo">
        <span class="etapa__marca" aria-hidden="true">3</span>
        Destino
        <span class="etapa__apoio">quem recebeu este lote</span>
      </h3>

      <p v-if="!destinos.length" class="vazio">
        Nenhuma expedição registrada. O lote inteiro ainda está na agroindústria.
      </p>

      <ul v-else class="cartoes">
        <li v-for="destino in destinos" :key="destino.expedicao_id" class="cartao-cadeia">
          <div class="cartao-cadeia__topo">
            <h4>{{ destino.cliente?.nome }}</h4>
          </div>
          <dl class="dados">
            <div>
              <dt>Data</dt>
              <dd class="numero">{{ formatarData(destino.data_expedicao) }}</dd>
            </div>
            <div>
              <dt>Quantidade</dt>
              <dd class="numero">{{ formatarQuantidade(destino.quantidade, percurso.lote.unidade_medida) }}</dd>
            </div>
            <div>
              <dt>Nota fiscal</dt>
              <dd class="numero">{{ destino.documento_fiscal || '—' }}</dd>
            </div>
            <div>
              <dt>Município</dt>
              <dd>{{ destino.cliente?.localidade || '—' }}</dd>
            </div>
            <div v-if="destino.cliente?.contato" class="dados__larga">
              <dt>Contato</dt>
              <dd>{{ destino.cliente.contato }}</dd>
            </div>
          </dl>
          <p class="rodape">
            <button class="botao-link" type="button" @click="emit('ver-cliente', destino.cliente.id)">
              Outros lotes deste cliente
            </button>
          </p>
        </li>
      </ul>

      <p v-if="destinos.length" class="saldo" :class="{ 'saldo--zerado': saldo <= 0 }">
        <template v-if="saldo > 0">
          Ainda na agroindústria:
          <strong class="numero">{{ formatarQuantidade(saldo, percurso.lote.unidade_medida) }}</strong>
        </template>
        <template v-else>Lote totalmente expedido.</template>
      </p>
    </section>
  </div>
</template>

<style scoped>
.cadeia {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.etapa {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.etapa__titulo {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: 0.5rem;
  font-size: var(--tipo-subtitulo);
}

.etapa__marca {
  display: inline-grid;
  place-items: center;
  width: 1.6rem;
  height: 1.6rem;
  border-radius: 50%;
  background: var(--verde-700);
  color: var(--branco);
  font-size: var(--tipo-meta);
  align-self: center;
}

.etapa__apoio {
  font-size: var(--tipo-rotulo);
  font-weight: 400;
  color: var(--cinza-500);
}

.seta {
  margin: 0;
  padding-left: 0.45rem;
  font-size: var(--tipo-secao);
  line-height: 1;
  color: var(--cinza-300);
}

.cartoes {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.cartao-cadeia {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  padding: 1rem 1.1rem;
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  background: var(--branco);
}

.cartao-cadeia--destaque {
  border-color: var(--verde-500);
  box-shadow: inset 3px 0 0 var(--verde-500);
}

.cartao-cadeia__topo {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.cartao-cadeia__topo h4 {
  margin: 0;
  font-size: var(--tipo-corpo);
}

.dados {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.7rem 1rem;
  margin: 0;
}

.dados__larga {
  grid-column: 1 / -1;
}

.dados dt {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.dados dd {
  display: flex;
  flex-direction: column;
  margin: 0.1rem 0 0;
  font-size: var(--tipo-compacto);
}

.rodape {
  margin: auto 0 0;
  padding-top: 0.6rem;
  border-top: 1px solid var(--cinza-100);
  font-size: var(--tipo-rotulo);
}

.lote {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  padding: 1.1rem 1.25rem;
  border-radius: var(--raio);
  background: var(--verde-100);
  border: 1px solid #c4e2d0;
}

.lote__codigo {
  font-size: var(--tipo-grande);
  font-weight: 700;
  color: var(--verde-900);
  text-decoration: none;
}

.lote__codigo:hover {
  text-decoration: underline;
}

.lote__produto {
  font-weight: 600;
}

.vazio {
  padding: 1rem 1.1rem;
  border: 1px dashed var(--cinza-300);
  border-radius: var(--raio);
  color: var(--cinza-700);
}

.saldo {
  align-self: flex-start;
  padding: 0.5rem 0.85rem;
  border-radius: var(--raio-sm);
  background: var(--laranja-100);
  color: var(--cinza-900);
  font-size: var(--tipo-compacto);
}

.saldo--zerado {
  background: var(--cinza-100);
}

.etiqueta {
  padding: 0.1rem 0.55rem;
  border-radius: 999px;
  font-size: var(--tipo-mini);
  font-weight: 700;
  background: var(--verde-100);
  color: var(--verde-900);
}

@media (max-width: 520px) {
  .dados {
    grid-template-columns: 1fr;
  }
}
</style>
