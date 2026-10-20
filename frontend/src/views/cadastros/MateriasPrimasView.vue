<script setup>
import { computed, onMounted } from 'vue'

import { materiasPrimasApi } from '@/api/cadastros'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import DistintivoSituacao from '@/components/ui/DistintivoSituacao.vue'
import MenuAcoes from '@/components/ui/MenuAcoes.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useCrud } from '@/composables/useCrud'
import { formatarMoeda, formatarQuantidade, plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useCadastrosStore } from '@/stores/cadastros'
import { useOpcoesStore } from '@/stores/opcoes'

const auth = useAuthStore()
const opcoes = useOpcoesStore()
const cadastros = useCadastrosStore()

const crud = useCrud({
  api: materiasPrimasApi,
  rotuloItem: 'matéria-prima',
  formVazio: () => ({
    nome: '',
    unidade_medida: 'kg',
    custo_unitario_referencia: '',
    estoque_minimo: '',
    ativo: true,
  }),
  aoMudar: () => cadastros.invalidar(),
})

const colunas = computed(() => [
  { chave: 'nome', rotulo: 'Matéria-prima' },
  { chave: 'unidade_medida', rotulo: 'Unidade' },
  ...(auth.pode('custos.ver') ? [{ chave: 'custo_unitario_referencia', rotulo: 'Custo de referência', alinhamento: 'direita' }] : []),
  { chave: 'estoque_minimo', rotulo: 'Estoque mínimo', alinhamento: 'direita' },
  { chave: 'total_consumos', rotulo: 'Usos', alinhamento: 'direita' },
  { chave: 'ativo', rotulo: 'Situação' },
])

const situacoes = [
  { valor: '', rotulo: 'Todas' },
  { valor: '1', rotulo: 'Somente ativas' },
  { valor: '0', rotulo: 'Somente inativas' },
]

onMounted(() => {
  opcoes.carregar()
  crud.carregar()
})

async function alternarSituacao(materiaPrima) {
  await materiasPrimasApi.atualizar(materiaPrima.id, {
    ...materiaPrima,
    ativo: !materiaPrima.ativo,
  })
  await crud.carregar()
}
</script>
<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Matérias-primas</h1>
        <p class="texto-secundario">Insumos utilizados na produção.</p>
      </div>
      <button
        v-if="auth.pode('cadastros.gerenciar')"
        class="botao botao--primario"
        type="button"
        @click="crud.abrirCriacao()"
      >
        Nova matéria-prima
      </button>
    </header>
    <BarraFiltros :ativos="crud.filtros.ativo ? 1 : 0" :pode-limpar="crud.temFiltro" @limpar="crud.limparFiltros()">
      <template #principal>
        <CampoTexto
          v-model="crud.filtros.busca"
          rotulo="Buscar pelo nome"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
      <CampoSelecao v-model="crud.filtros.ativo" rotulo="Situação" :opcoes="situacoes" />
    </BarraFiltros>
    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(crud.paginacao.total, 'matéria-prima', 'matérias-primas') }}</h2>
        <span class="secao-cab__meta">{{ crud.temFiltro ? 'com os filtros aplicados' : 'todos os cadastrados' }}</span>
      </div>
      <TabelaCadastro
        :colunas="colunas"
        :linhas="crud.itens"
        :carregando="crud.carregando"
        :erro="crud.erroLista"
        :recarregar="crud.carregar"
        :tem-acoes="auth.pode('cadastros.gerenciar')"
        :mensagem-vazia="crud.temFiltro ? 'Nenhum resultado para os filtros aplicados.' : 'Nenhuma matéria-prima cadastrada ainda.'"
      >
        <template #vazio>
          <button v-if="crud.temFiltro" class="botao botao--secundario" type="button" @click="crud.limparFiltros()">
            Limpar filtros
          </button>
          <button v-else-if="auth.pode('cadastros.gerenciar')" class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
            Cadastrar a primeira matéria-prima
          </button>
        </template>
        <template #celula-custo_unitario_referencia="{ linha }">
          <span class="numero">{{ formatarMoeda(linha.custo_unitario_referencia) }}</span>
        </template>
        <template #celula-estoque_minimo="{ linha }">
          <span v-if="linha.estoque_minimo === null" class="texto-secundario">sem alerta</span>
          <span v-else class="numero">
            {{ formatarQuantidade(linha.estoque_minimo, linha.unidade_medida) }}
          </span>
        </template>
        <template #celula-total_consumos="{ linha }">
          <span class="numero">{{ linha.total_consumos }}</span>
        </template>
        <template #celula-ativo="{ linha }">
          <DistintivoSituacao :ativo="linha.ativo" />
        </template>
          <template #acoes="{ linha }">
            <button class="botao-link" type="button" @click="crud.abrirEdicao(linha)">Editar</button>
            <MenuAcoes :rotulo="linha.nome">
              <button class="menu-acoes__item" type="button" @click="alternarSituacao(linha)">
                {{ linha.ativo ? 'Inativar' : 'Reativar' }}
              </button>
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
      <form id="form-materia-prima" class="pilha pilha--sm" novalidate @submit.prevent="crud.salvar()">
        <ResumoErros
          v-if="crud.erroForm || Object.keys(crud.erros).length"
          :erros="crud.erros"
          :mensagem="crud.erroForm || 'Revise os campos destacados.'"
          seletor="#form-materia-prima"
        />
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
          ajuda="Como esta matéria-prima é recebida e medida"
        />
        <CampoTexto
          v-model="crud.form.custo_unitario_referencia"
          rotulo="Custo de referência (R$)"
          tipo="number"
          minimo="0"
          :maximo="LIMITES.VALOR_MAXIMO"
          passo="0.0001"
          inputmode="decimal"
          :erro="crud.erros.custo_unitario_referencia"
          ajuda="Opcional. Só sugere um valor ao registrar o lote. O custo que vale nos cálculos é o preço real daquela compra."
        />
        <CampoTexto
          v-model="crud.form.estoque_minimo"
          :rotulo="`Estoque mínimo (${crud.form.unidade_medida})`"
          tipo="number"
          minimo="0"
          :maximo="LIMITES.QUANTIDADE_MAXIMA"
          passo="0.0001"
          inputmode="decimal"
          :erro="crud.erros.estoque_minimo"
          ajuda="Opcional. Abaixo deste saldo, a matéria-prima entra no alerta de reposição do estoque. Deixe vazio para insumos comprados por demanda, como fruta fresca, em que um mínimo dispararia aviso o tempo todo."
        />
        <label class="interruptor">
          <input v-model="crud.form.ativo" type="checkbox" />
          <span>Matéria-prima ativa (aparece nas opções ao registrar um lote)</span>
        </label>
      </form>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.fecharModal()">
          Cancelar
        </button>
        <button
          class="botao botao--primario"
          type="submit"
          form="form-materia-prima"
          :disabled="crud.salvando"
        >
          {{ crud.salvando ? 'Salvando…' : 'Salvar' }}
        </button>
      </template>
    </ModalDialogo>
    <ModalDialogo
      :aberto="Boolean(crud.itemParaExcluir)"
      titulo="Excluir matéria-prima"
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
        <p v-if="crud.itemParaExcluir?.total_consumos > 0" class="alerta alerta--info">
          Esta matéria-prima já foi usada em {{ plural(crud.itemParaExcluir.total_consumos, 'lote', 'lotes') }}.
          Nesse caso a exclusão não é permitida, porque é ela que liga o lote de origem aos lotes
          produzidos. Use <strong>Inativar</strong>.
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


.interruptor {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  min-height: var(--alvo);
  font-size: var(--tipo-compacto);
  cursor: pointer;
}

.interruptor input {
  width: 20px;
  height: 20px;
  accent-color: var(--verde-700);
}

@media (max-width: 620px) {

  .cabecalho .botao {
    width: 100%;
  }
}
</style>
