<script setup>
import { computed, useId } from 'vue'

import { ACOES_DOS_NIVEIS, NIVEIS_DA_TABELA, oQueVocePodeFazer } from '@/ajuda/niveis'
import { itemDaNavegacao } from '@/navegacao'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const id = useId()

const permitidas = computed(() => oQueVocePodeFazer(auth.pode))
const primeiraTela = computed(() => itemDaNavegacao(auth.telaInicial)?.rotulo ?? '')
</script>

<template>
  <div class="niveis">
    <p>
      Você entra como <strong>{{ auth.nivelRotulo }}</strong>.
      <template v-if="primeiraTela">Ao entrar, o sistema abre o <strong>{{ primeiraTela }}</strong>.</template>
    </p>

    <div class="niveis__bloco">
      <h4 :id="`${id}-voce`">O que você pode fazer</h4>
      <ul class="niveis__lista" :aria-labelledby="`${id}-voce`">
        <li v-for="acao in permitidas" :key="acao">{{ acao }}</li>
      </ul>
    </div>

    <div class="niveis__bloco">
      <h4 :id="`${id}-tabela`">Os três níveis</h4>
      <div class="tabela-area">
        <table class="tabela niveis__tabela" :aria-labelledby="`${id}-tabela`">
          <thead>
            <tr>
              <th scope="col">O que faz</th>
              <th v-for="nivel in NIVEIS_DA_TABELA" :key="nivel" scope="col">{{ nivel }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="linha in ACOES_DOS_NIVEIS" :key="linha.acao">
              <th scope="row">{{ linha.acao }}</th>
              <td v-for="(celula, indice) in linha.niveis" :key="NIVEIS_DA_TABELA[indice]" :data-rotulo="NIVEIS_DA_TABELA[indice]">
                {{ celula }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <p v-if="auth.pode('usuarios.gerenciar')">Para mudar o nível de uma pessoa, use <strong>Editar</strong> na tela <strong>Usuários</strong>.</p>
    <p v-else>Quem muda o nível de acesso é o administrador. Se precisar fazer algo que não está na sua lista, fale com ele.</p>
  </div>
</template>

<style scoped>
.niveis {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-4);
  align-self: stretch;
}

.niveis__bloco {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-2);
}

.niveis h4 {
  font-size: var(--tipo-rotulo);
  font-weight: 650;
  color: var(--cinza-700);
}

.niveis__lista {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-1);
  margin: 0;
  padding-left: 1.2rem;
}

.niveis__tabela tbody th {
  padding: var(--espaco-1) var(--espaco-3) var(--espaco-1) 0;
  border-bottom: 1px solid var(--cinza-100);
  font-size: var(--tipo-compacto);
  font-weight: 600;
  color: var(--cinza-900);
  white-space: normal;
}

.niveis__tabela tbody tr:last-child th {
  border-bottom: none;
}

.niveis__tabela td {
  height: auto;
  padding-top: var(--espaco-2);
  padding-bottom: var(--espaco-2);
}

@media (max-width: 768px) {
  .niveis__tabela tr {
    --colunas-celular: 3;
  }

  .niveis__tabela tbody th {
    grid-column: 1 / -1;
    padding: 0;
    border-bottom: none;
  }
}
</style>
