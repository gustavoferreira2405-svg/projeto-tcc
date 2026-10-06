<script setup>
import SimboloMarca from '@/components/marca/SimboloMarca.vue'

defineProps({
  largo: { type: Boolean, default: false },
})
</script>

<template>
  <div class="acesso-layout" :class="{ 'acesso-layout--largo': largo }">
    <section class="marca" aria-label="Sobre o sistema">
      <div class="marca__conteudo">
        <RouterLink class="marca__identidade" :to="{ name: 'login' }">
          <SimboloMarca />
          <span>
            <span class="marca__nome">Gestão da Produção</span>
            <span class="marca__setor">Agroindústria</span>
          </span>
        </RouterLink>

        <svg class="fluxo" viewBox="0 0 440 186" role="img" aria-labelledby="fluxo-titulo">
          <title id="fluxo-titulo">
            O recebimento, o lote de produção e a expedição derivam estoque, rastreabilidade,
            custo de matéria-prima e indicadores.
          </title>

          <g class="fluxo__caixa">
            <rect x="1" y="8" width="150" height="42" rx="8" />
            <rect x="1" y="72" width="150" height="42" rx="8" />
            <rect x="1" y="136" width="150" height="42" rx="8" />
          </g>

          <g class="fluxo__rotulo">
            <text x="76" y="34">Recebimento</text>
            <text x="76" y="98">Lote de produção</text>
            <text x="76" y="162">Expedição</text>
          </g>

          <g class="fluxo__linha">
            <path d="M151 29 C 178 29, 178 93, 200 93" />
            <path d="M151 93 L 200 93" />
            <path d="M151 157 C 178 157, 178 93, 200 93" />
            <path d="M200 93 C 228 93, 228 17, 258 17" />
            <path d="M200 93 C 228 93, 228 68, 258 68" />
            <path d="M200 93 C 228 93, 228 119, 258 119" />
            <path d="M200 93 C 228 93, 228 170, 258 170" />
          </g>

          <circle class="fluxo__no" cx="200" cy="93" r="4" />

          <g class="fluxo__derivado">
            <text x="268" y="22">Estoque</text>
            <text x="268" y="73">Rastreabilidade</text>
            <text x="268" y="124">Custo de matéria-prima</text>
            <text x="268" y="175">Indicadores</text>
          </g>
        </svg>

        <p class="marca__legenda">Três registros à esquerda. Tudo à direita é calculado.</p>
      </div>
    </section>

    <main id="conteudo" class="acesso" tabindex="-1">
      <div class="acesso__caixa">
        <slot />
      </div>
    </main>
  </div>
</template>

<style scoped>
.acesso-layout {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1.05fr 1fr;
  background: var(--branco);
}

.acesso-layout--largo {
  grid-template-columns: 0.8fr 1.2fr;
}

.marca {
  position: relative;
  display: flex;
  align-items: center;
  overflow: hidden;
  padding: clamp(2rem, 4vw, 3.5rem);
  color: var(--branco);
  background:
    radial-gradient(120% 90% at 15% 0%, #21723f 0%, transparent 55%),
    linear-gradient(155deg, var(--verde-900) 0%, #0d3520 100%);
}

.marca__conteudo {
  display: flex;
  flex-direction: column;
  gap: 2.25rem;
  width: 100%;
  max-width: 30rem;
}

.marca__identidade {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  color: inherit;
  text-decoration: none;
  align-self: flex-start;
  border-radius: var(--raio);
}

.marca__identidade > span {
  display: flex;
  flex-direction: column;
}

.marca__nome {
  font-size: 1.05rem;
  font-weight: 600;
  letter-spacing: 0.01em;
}

.marca__setor {
  font-size: 0.8125rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.7);
}

.fluxo {
  width: 100%;
  height: auto;
}

.fluxo__caixa rect {
  fill: rgba(255, 255, 255, 0.09);
  stroke: rgba(255, 255, 255, 0.28);
  stroke-width: 1;
}

.fluxo__rotulo text {
  fill: var(--branco);
  font-size: 14px;
  font-weight: 600;
  text-anchor: middle;
}

.fluxo__linha path {
  fill: none;
  stroke: rgba(255, 255, 255, 0.28);
  stroke-width: 1.25;
}

.fluxo__no {
  fill: var(--verde-500);
}

.fluxo__derivado text {
  fill: rgba(255, 255, 255, 0.82);
  font-size: 14px;
}

.marca__legenda {
  margin: 0;
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.7);
}

.acesso {
  display: grid;
  place-items: center;
  padding: 3rem 1.5rem;
}

.acesso:focus {
  outline: none;
}

.acesso__caixa {
  width: 100%;
  max-width: 24rem;
}

.acesso-layout--largo .acesso__caixa {
  max-width: 38rem;
}

@media (max-width: 900px) {
  .acesso-layout,
  .acesso-layout--largo {
    grid-template-columns: 1fr;
    grid-template-rows: auto 1fr;
  }

  .marca {
    padding: 1.75rem 1.5rem;
  }

  .marca__conteudo {
    gap: 1.25rem;
    max-width: none;
  }

  .fluxo,
  .marca__legenda {
    display: none;
  }

  .acesso {
    padding: 2.25rem 1.25rem 3rem;
    align-items: start;
  }
}
</style>
