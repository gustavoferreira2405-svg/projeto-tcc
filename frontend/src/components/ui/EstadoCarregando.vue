<script setup>
defineProps({
  rotulo: { type: String, default: 'Carregando…' },
  forma: { type: String, default: 'tabela' },
  quantidade: { type: Number, default: 5 },
})

const larguras = ['72%', '58%', '84%', '64%', '78%', '52%']
</script>

<template>
  <div class="carregando" :class="`carregando--${forma}`" role="status">
    <p class="carregando__rotulo">{{ rotulo }}</p>

    <div v-if="forma === 'regua'" class="carregando__regua" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="carregando__item">
        <span class="osso osso--rotulo" />
        <span class="osso osso--valor" />
        <span class="osso osso--nota" />
      </div>
    </div>

    <div v-else-if="forma === 'pagina'" class="carregando__pagina" aria-hidden="true">
      <span class="osso osso--titulo" />
      <span class="osso osso--texto" />
      <span class="osso osso--bloco" />
      <span class="osso osso--texto" style="width: 64%" />
      <span class="osso osso--texto" style="width: 48%" />
    </div>

    <div v-else class="carregando__tabela" aria-hidden="true">
      <div v-for="n in quantidade" :key="n" class="carregando__linha">
        <span class="osso osso--codigo" />
        <span class="osso" :style="{ width: larguras[n % larguras.length] }" />
        <span class="osso osso--curto" />
      </div>
    </div>
  </div>
</template>

<style scoped>
.carregando {
  display: grid;
  gap: var(--espaco-3);
  animation: surgir 0.2s ease-out 0.15s both;
}

.carregando__rotulo {
  font-size: var(--tipo-rotulo);
  color: var(--cinza-500);
}

.osso {
  display: block;
  height: 0.875rem;
  border-radius: var(--raio-sm);
  background: var(--borda);
  animation: pulsar 1.4s ease-in-out infinite;
}

.carregando__tabela {
  display: grid;
}

.carregando__linha {
  display: grid;
  grid-template-columns: 9rem minmax(0, 1fr) 5rem;
  align-items: center;
  gap: var(--espaco-5);
  padding: var(--espaco-4) var(--espaco-3);
  border-bottom: 1px solid var(--cinza-100);
}

.osso--codigo {
  height: 1.5rem;
}

.carregando__regua {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  background: var(--branco);
  border: 1px solid var(--borda);
  border-radius: var(--raio);
}

.carregando__item {
  display: grid;
  gap: var(--espaco-2);
  padding: var(--espaco-4) var(--espaco-5);
}

.carregando__item + .carregando__item {
  border-left: 1px solid var(--borda);
}

.osso--rotulo {
  width: 55%;
}

.osso--valor {
  width: 70%;
  height: 2.25rem;
}

.osso--nota {
  width: 40%;
  height: 0.75rem;
}

.carregando__pagina {
  display: grid;
  gap: var(--espaco-3);
  max-width: 48rem;
}

.osso--titulo {
  width: 40%;
  height: 1.75rem;
}

.osso--bloco {
  height: 7rem;
  border-radius: var(--raio);
}

@media (max-width: 860px) {
  .carregando__regua {
    grid-template-columns: 1fr;
  }

  .carregando__item + .carregando__item {
    border-left: none;
    border-top: 1px solid var(--borda);
  }
}

@media (max-width: 560px) {
  .carregando__linha {
    grid-template-columns: 7rem minmax(0, 1fr);
  }

  .osso--curto {
    display: none;
  }
}

@keyframes surgir {
  from {
    opacity: 0;
  }
}

@keyframes pulsar {
  50% {
    opacity: 0.5;
  }
}

@media (prefers-reduced-motion: reduce) {
  .carregando,
  .osso {
    animation: none;
  }
}
</style>
