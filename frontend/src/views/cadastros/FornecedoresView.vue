<script setup>
import { onMounted } from 'vue'

import { fornecedoresApi } from '@/api/cadastros'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import MenuAcoes from '@/components/ui/MenuAcoes.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useCrud } from '@/composables/useCrud'
import { plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useCadastrosStore } from '@/stores/cadastros'

const auth = useAuthStore()
const cadastros = useCadastrosStore()

const crud = useCrud({
  api: fornecedoresApi,
  rotuloItem: 'fornecedor',
  formVazio: () => ({ nome: '', documento: '', contato: '' }),
  aoMudar: () => cadastros.invalidar(),
})

const colunas = [
  { chave: 'nome', rotulo: 'Fornecedor' },
  { chave: 'documento', rotulo: 'CNPJ / CPF' },
  { chave: 'contato', rotulo: 'Contato' },
  { chave: 'total_fornecimentos', rotulo: 'Entregas', alinhamento: 'direita' },
]

onMounted(() => crud.carregar())
</script>
<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Fornecedores</h1>
        <p class="texto-secundario">De quem a agroindústria compra matéria-prima.</p>
        <ComoFunciona>
          <p>
            O fornecedor informado em cada recebimento leva a rastreabilidade até a procedência da
            matéria-prima.
          </p>
        </ComoFunciona>
      </div>
      <button
        v-if="auth.pode('cadastros.gerenciar')"
        class="botao botao--primario"
        type="button"
        @click="crud.abrirCriacao()"
      >
        Novo fornecedor
      </button>
    </header>
    <BarraFiltros :ativos="0" :pode-limpar="crud.temFiltro" @limpar="crud.limparFiltros()">
      <template #principal>
        <CampoTexto
          v-model="crud.filtros.busca"
          rotulo="Buscar por nome ou documento"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
    </BarraFiltros>
    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(crud.paginacao.total, 'fornecedor', 'fornecedores') }}</h2>
        <span class="secao-cab__meta">{{ crud.temFiltro ? 'com os filtros aplicados' : 'todos os cadastrados' }}</span>
      </div>
      <TabelaCadastro
        :colunas="colunas"
        :linhas="crud.itens"
        :carregando="crud.carregando"
        :erro="crud.erroLista"
        :recarregar="crud.carregar"
        :tem-acoes="auth.pode('cadastros.gerenciar')"
        :mensagem-vazia="crud.temFiltro ? 'Nenhum resultado para os filtros aplicados.' : 'Nenhum fornecedor cadastrado ainda.'"
      >
        <template #vazio>
          <button v-if="crud.temFiltro" class="botao botao--secundario" type="button" @click="crud.limparFiltros()">
            Limpar filtros
          </button>
          <button v-else-if="auth.pode('cadastros.gerenciar')" class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
            Cadastrar o primeiro fornecedor
          </button>
        </template>
        <template #celula-documento="{ linha }">
          <span class="numero">{{ linha.documento || '—' }}</span>
        </template>
        <template #celula-contato="{ linha }">
          {{ linha.contato || '—' }}
        </template>
        <template #celula-total_fornecimentos="{ linha }">
          <span class="numero">{{ linha.total_fornecimentos }}</span>
        </template>
          <template #acoes="{ linha }">
            <button class="botao-link" type="button" @click="crud.abrirEdicao(linha)">Editar</button>
            <MenuAcoes :rotulo="linha.nome">
              <button class="menu-acoes__item menu-acoes__item--perigo" type="button" @click="crud.pedirExclusao(linha)">
                Excluir
              </button>
            </MenuAcoes>
          </template>
      </TabelaCadastro>
      <PaginacaoSimples
        v-model="crud.filtros.pagina"
        :ultima-pagina="crud.paginacao.ultimaPagina"
        :total="crud.paginacao.total"
      />
    </div>
    <ModalDialogo :aberto="crud.modalAberto" :titulo="crud.tituloForm" @fechar="crud.fecharModal()">
      <form id="form-fornecedor" class="pilha pilha--sm" novalidate @submit.prevent="crud.salvar()">
        <ResumoErros
          v-if="crud.erroForm || Object.keys(crud.erros).length"
          :erros="crud.erros"
          :mensagem="crud.erroForm || 'Revise os campos destacados.'"
          seletor="#form-fornecedor"
        />
        <CampoTexto
          v-model="crud.form.nome"
          rotulo="Nome"
          :limite-caracteres="LIMITES.NOME"
          obrigatorio
          :erro="crud.erros.nome"
        />
        <CampoTexto
          v-model="crud.form.documento"
          rotulo="CNPJ ou CPF"
          :limite-caracteres="LIMITES.DOCUMENTO"
          :erro="crud.erros.documento"
          ajuda="Opcional. Pode ser digitado com ou sem pontuação."
        />
        <CampoTexto
          v-model="crud.form.contato"
          rotulo="Contato"
          :limite-caracteres="LIMITES.NOME"
          :erro="crud.erros.contato"
          ajuda="Telefone ou e-mail para acionar em caso de recall."
        />
      </form>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.fecharModal()">
          Cancelar
        </button>
        <button
          class="botao botao--primario"
          type="submit"
          form="form-fornecedor"
          :disabled="crud.salvando"
        >
          {{ crud.salvando ? 'Salvando…' : 'Salvar' }}
        </button>
      </template>
    </ModalDialogo>
    <ModalDialogo
      :aberto="Boolean(crud.itemParaExcluir)"
      titulo="Excluir fornecedor"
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
        <p v-if="crud.itemParaExcluir?.total_fornecimentos > 0" class="alerta alerta--info">
          Este fornecedor consta em {{ plural(crud.itemParaExcluir.total_fornecimentos, 'entrega', 'entregas') }} de
          matéria-prima. A exclusão não é permitida: ele é a origem registrada dessas entregas.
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

.cabecalho .pilha {
  max-width: 60ch;
}


@media (max-width: 620px) {

  .cabecalho .botao {
    width: 100%;
  }
}
</style>
