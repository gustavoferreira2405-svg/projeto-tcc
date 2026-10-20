<script setup>
import { computed, onMounted, ref } from 'vue'

import { clientesApi } from '@/api/cadastros'
import { contaApi } from '@/api/conta'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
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

const auth = useAuthStore()

const crud = useCrud({
  api: clientesApi,
  rotuloItem: 'cliente',
  formVazio: () => ({ nome: '', documento: '', municipio: '', uf: '', contato: '', ativo: true }),
})

const ufs = ref([])
const opcoesUf = computed(() => ufs.value.map((uf) => ({ valor: uf, rotulo: uf })))
const opcoesSituacao = [
  { valor: true, rotulo: 'Ativo' },
  { valor: false, rotulo: 'Inativo, não recebe novas expedições' },
]

const colunas = [
  { chave: 'nome', rotulo: 'Cliente' },
  { chave: 'documento', rotulo: 'CNPJ / CPF' },
  { chave: 'localidade', rotulo: 'Município' },
  { chave: 'contato', rotulo: 'Contato' },
  { chave: 'total_expedicoes', rotulo: 'Expedições', alinhamento: 'direita' },
]

onMounted(async () => {
  crud.carregar()
  try {
    ufs.value = (await contaApi.opcoesDeCadastro()).ufs
  } catch {
    ufs.value = []
  }
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Clientes</h1>
        <p class="texto-secundario">Quem recebe o produto acabado.</p>
        <ComoFunciona>
          <p>
            O cliente informado na expedição fecha a rastreabilidade: é por ele que o sistema sabe a
            quem avisar num recall.
          </p>
        </ComoFunciona>
      </div>
      <button
        v-if="auth.pode('cadastros.gerenciar')"
        class="botao botao--primario"
        type="button"
        @click="crud.abrirCriacao()"
      >
        Novo cliente
      </button>
    </header>

    <BarraFiltros :ativos="0" :pode-limpar="crud.temFiltro" @limpar="crud.limparFiltros()">
      <template #principal>
        <CampoTexto
          v-model="crud.filtros.busca"
          rotulo="Buscar por nome, documento ou município"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
    </BarraFiltros>
    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(crud.paginacao.total, 'cliente', 'clientes') }}</h2>
        <span class="secao-cab__meta">{{ crud.temFiltro ? 'com os filtros aplicados' : 'todos os cadastrados' }}</span>
      </div>
      <TabelaCadastro
        :colunas="colunas"
        :linhas="crud.itens"
        :carregando="crud.carregando"
        :erro="crud.erroLista"
        :recarregar="crud.carregar"
        :tem-acoes="true"
        :mensagem-vazia="crud.temFiltro ? 'Nenhum resultado para os filtros aplicados.' : 'Nenhum cliente cadastrado ainda.'"
      >
        <template #vazio>
          <button v-if="crud.temFiltro" class="botao botao--secundario" type="button" @click="crud.limparFiltros()">
            Limpar filtros
          </button>
          <button v-else-if="auth.pode('cadastros.gerenciar')" class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
            Cadastrar o primeiro cliente
          </button>
        </template>
        <template #celula-nome="{ linha }">
          {{ linha.nome }}
          <span v-if="!linha.ativo" class="etiqueta etiqueta--aviso">inativo</span>
        </template>
        <template #celula-documento="{ linha }">
          <span class="numero">{{ linha.documento || '—' }}</span>
        </template>
        <template #celula-localidade="{ linha }">
          {{ linha.localidade || '—' }}
        </template>
        <template #celula-contato="{ linha }">
          {{ linha.contato || '—' }}
        </template>
        <template #celula-total_expedicoes="{ linha }">
          <span class="numero">{{ linha.total_expedicoes }}</span>
        </template>
          <template #acoes="{ linha }">
            <RouterLink
              class="botao-link"
              :to="{ name: 'rastreabilidade', query: { modo: 'cliente', cliente_id: linha.id } }"
            >
              Lotes recebidos
            </RouterLink>
            <template v-if="auth.pode('cadastros.gerenciar')">
              <button class="botao-link" type="button" @click="crud.abrirEdicao(linha)">Editar</button>
              <MenuAcoes :rotulo="linha.nome">
                <button class="menu-acoes__item menu-acoes__item--perigo" type="button" @click="crud.pedirExclusao(linha)">
                  Excluir
                </button>
              </MenuAcoes>
            </template>
          </template>
      </TabelaCadastro>
      <PaginacaoSimples
        v-model="crud.filtros.pagina"
        :ultima-pagina="crud.paginacao.ultimaPagina"
        :total="crud.paginacao.total"
      />
    </div>

    <ModalDialogo :aberto="crud.modalAberto" :titulo="crud.tituloForm" @fechar="crud.fecharModal()">
      <form id="form-cliente" class="pilha pilha--sm" novalidate @submit.prevent="crud.salvar()">
        <ResumoErros
          v-if="crud.erroForm || Object.keys(crud.erros).length"
          :erros="crud.erros"
          :mensagem="crud.erroForm || 'Revise os campos destacados.'"
          seletor="#form-cliente"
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
        <div class="lado-a-lado">
          <CampoTexto
            v-model="crud.form.municipio"
            rotulo="Município"
            :limite-caracteres="80"
            :erro="crud.erros.municipio"
          />
          <CampoSelecao
            v-model="crud.form.uf"
            rotulo="UF"
            placeholder="—"
            :opcoes="opcoesUf"
            :erro="crud.erros.uf"
          />
        </div>
        <CampoTexto
          v-model="crud.form.contato"
          rotulo="Contato"
          :limite-caracteres="LIMITES.NOME"
          :erro="crud.erros.contato"
          ajuda="Telefone ou e-mail para avisar em caso de recall."
        />
        <CampoSelecao
          v-if="crud.form.id"
          v-model="crud.form.ativo"
          rotulo="Situação"
          :opcoes="opcoesSituacao"
          :erro="crud.erros.ativo"
        />
      </form>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.fecharModal()">Cancelar</button>
        <button class="botao botao--primario" type="submit" form="form-cliente" :disabled="crud.salvando">
          {{ crud.salvando ? 'Salvando…' : 'Salvar' }}
        </button>
      </template>
    </ModalDialogo>

    <ModalDialogo
      :aberto="Boolean(crud.itemParaExcluir)"
      titulo="Excluir cliente"
      largura-maxima="440px"
      @fechar="crud.cancelarExclusao()"
    >
      <div class="pilha pilha--sm">
        <p v-if="crud.erroExclusao" class="alerta alerta--erro" role="alert">{{ crud.erroExclusao }}</p>
        <p>
          Excluir <strong>{{ crud.itemParaExcluir?.nome }}</strong> permanentemente?
        </p>
        <p v-if="crud.itemParaExcluir?.total_expedicoes > 0" class="alerta alerta--info">
          Este cliente recebeu {{ crud.itemParaExcluir.total_expedicoes }} expedição(ões). A exclusão
          não é permitida, porque ele é o destino registrado desses lotes. Marque como inativo.
        </p>
      </div>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.cancelarExclusao()">Cancelar</button>
        <button class="botao botao--perigo" type="button" :disabled="crud.excluindo" @click="crud.confirmarExclusao()">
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


.lado-a-lado {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 7rem;
  gap: 1rem;
}

@media (max-width: 620px) {

  .cabecalho .botao {
    width: 100%;
  }
}
</style>
