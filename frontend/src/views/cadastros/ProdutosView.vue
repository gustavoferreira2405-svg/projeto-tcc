<script setup>
import { onMounted } from 'vue'

import { produtosApi } from '@/api/cadastros'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import DistintivoSituacao from '@/components/ui/DistintivoSituacao.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useCrud } from '@/composables/useCrud'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useCadastrosStore } from '@/stores/cadastros'
import { useOpcoesStore } from '@/stores/opcoes'

const auth = useAuthStore()
const opcoes = useOpcoesStore()
const cadastros = useCadastrosStore()

const crud = useCrud({
  api: produtosApi,
  rotuloItem: 'produto',
  formVazio: () => ({ nome: '', unidade_medida: 'kg', descricao: '', ativo: true }),
  // O formulário do lote lista os produtos ativos. Sem avisar o store, um
  // produto criado aqui só apareceria lá depois de recarregar a página.
  aoMudar: () => cadastros.invalidar(),
})

const colunas = [
  { chave: 'nome', rotulo: 'Produto' },
  { chave: 'unidade_medida', rotulo: 'Unidade' },
  { chave: 'total_lotes', rotulo: 'Lotes', alinhamento: 'direita' },
  { chave: 'ativo', rotulo: 'Situação' },
]

const situacoes = [
  { valor: '', rotulo: 'Todos' },
  { valor: '1', rotulo: 'Somente ativos' },
  { valor: '0', rotulo: 'Somente inativos' },
]

onMounted(() => {
  opcoes.carregar()
  crud.carregar()
})

/** Alterna ativo/inativo direto da lista, sem abrir o formulário. */
async function alternarSituacao(produto) {
  await produtosApi.atualizar(produto.id, { ...produto, ativo: !produto.ativo })
  await crud.carregar()
}
</script>

<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Produtos</h1>
        <p class="texto-secundario">Produtos fabricados pela agroindústria.</p>
      </div>
      <button
        v-if="auth.gerenciaCadastros"
        class="botao botao--primario"
        type="button"
        @click="crud.abrirCriacao()"
      >
        Novo produto
      </button>
    </header>

    <div class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <div class="filtros">
          <CampoTexto
            v-model="crud.filtros.busca"
            rotulo="Buscar"
            tipo="search"
            :limite-caracteres="LIMITES.BUSCA"
            ajuda="Digite parte do nome do produto"
          />
          <CampoSelecao v-model="crud.filtros.ativo" rotulo="Situação" :opcoes="situacoes" />
        </div>

        <TabelaCadastro
          :colunas="colunas"
          :linhas="crud.itens"
          :carregando="crud.carregando"
          :erro="crud.erroLista"
          :tem-acoes="auth.gerenciaCadastros"
          :mensagem-vazia="crud.temFiltro ? 'Nenhum resultado para os filtros aplicados.' : 'Nenhum produto cadastrado ainda.'"
        >
          <template #celula-total_lotes="{ linha }">
            <span class="numero">{{ linha.total_lotes }}</span>
          </template>

          <template #celula-ativo="{ linha }">
            <DistintivoSituacao :ativo="linha.ativo" />
          </template>

          <template #acoes="{ linha }">
            <button class="botao-link" type="button" @click="crud.abrirEdicao(linha)">
              Editar
            </button>
            <button class="botao-link" type="button" @click="alternarSituacao(linha)">
              {{ linha.ativo ? 'Inativar' : 'Reativar' }}
            </button>
            <button class="botao-link botao-link--perigo" type="button" @click="crud.pedirExclusao(linha)">
              Excluir
            </button>
          </template>
        </TabelaCadastro>

        <PaginacaoSimples
          v-model="crud.filtros.pagina"
          :ultima-pagina="crud.paginacao.ultimaPagina"
          :total="crud.paginacao.total"
        />
      </div>
    </div>

    <!-- Formulário de criação e edição -->
    <ModalDialogo :aberto="crud.modalAberto" :titulo="crud.tituloForm" @fechar="crud.fecharModal()">
      <form id="form-produto" class="pilha pilha--sm" novalidate @submit.prevent="crud.salvar()">
        <p v-if="crud.erroForm" class="alerta alerta--erro" role="alert">{{ crud.erroForm }}</p>

        <CampoTexto
          v-model="crud.form.nome"
          rotulo="Nome"
          :limite-caracteres="LIMITES.NOME"
          obrigatorio
          :erro="crud.erros.nome"
        />

        <CampoSelecao
          v-model="crud.form.unidade_medida"
          rotulo="Unidade de medida"
          obrigatorio
          :opcoes="opcoes.unidadesMedida"
          :erro="crud.erros.unidade_medida"
          ajuda="Como a quantidade produzida será medida"
        />

        <CampoTexto
          v-model="crud.form.descricao"
          rotulo="Descrição"
          multilinha
          :limite-caracteres="LIMITES.TEXTO_LONGO"
          :erro="crud.erros.descricao"
        />

        <label class="interruptor">
          <input v-model="crud.form.ativo" type="checkbox" />
          <span>Produto ativo (aparece nas opções ao registrar um lote)</span>
        </label>
      </form>

      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.fecharModal()">
          Cancelar
        </button>
        <button class="botao botao--primario" type="submit" form="form-produto" :disabled="crud.salvando">
          {{ crud.salvando ? 'Salvando…' : 'Salvar' }}
        </button>
      </template>
    </ModalDialogo>

    <!-- Confirmação de exclusão -->
    <ModalDialogo
      :aberto="Boolean(crud.itemParaExcluir)"
      titulo="Excluir produto"
      largura-maxima="440px"
      @fechar="crud.cancelarExclusao()"
    >
      <div class="pilha pilha--sm">
        <p v-if="crud.erroExclusao" class="alerta alerta--erro" role="alert">
          {{ crud.erroExclusao }}
        </p>
        <p>
          Excluir <strong>{{ crud.itemParaExcluir?.nome }}</strong> permanentemente?
        </p>
        <p v-if="crud.itemParaExcluir?.total_lotes > 0" class="alerta alerta--info">
          Este produto já foi usado em {{ crud.itemParaExcluir.total_lotes }} lote(s). Nesse caso a
          exclusão não é permitida — use <strong>Inativar</strong> para tirá-lo da lista sem perder
          o histórico.
        </p>
      </div>

      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.cancelarExclusao()">
          Cancelar
        </button>
        <button
          class="botao botao--perigo"
          type="button"
          :disabled="crud.excluindo"
          @click="crud.confirmarExclusao()"
        >
          {{ crud.excluindo ? 'Excluindo…' : 'Excluir' }}
        </button>
      </template>
    </ModalDialogo>
  </section>
</template>

<style scoped>
.cabecalho {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.filtros {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 1rem;
  padding-bottom: 0.5rem;
}

.interruptor {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  min-height: var(--alvo);
  font-size: 0.9375rem;
  cursor: pointer;
}

.interruptor input {
  width: 20px;
  height: 20px;
  accent-color: var(--verde-700);
}

@media (max-width: 620px) {
  .filtros {
    grid-template-columns: 1fr;
  }

  .cabecalho .botao {
    width: 100%;
  }
}
</style>
