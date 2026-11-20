<script setup>
import { computed, onMounted, watch } from 'vue'

import { produtosApi } from '@/api/cadastros'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import DistintivoSituacao from '@/components/ui/DistintivoSituacao.vue'
import AcoesDaLinha from '@/components/ui/AcoesDaLinha.vue'
import CabecalhoPagina from '@/components/ui/CabecalhoPagina.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useCrud } from '@/composables/useCrud'
import { formatarQuantidade, plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useOpcoesStore } from '@/stores/opcoes'

const auth = useAuthStore()
const opcoes = useOpcoesStore()

const crud = useCrud({
  api: produtosApi,
  rotuloItem: 'produto',
  formVazio: () => ({ nome: '', unidade_medida: 'kg', descricao: '', ativo: true, destaque: false }),
})

const ajudaDoDestaque = computed(() => {
  if (!crud.form.ativo) return 'Produto inativo não fica em destaque.'

  const dias = crud.meta.dias_do_que_saiu
  const saiu = crud.editando?.saiu_recente
  const quantoSaiu = !saiu || !dias
    ? ''
    : saiu.expedicoes
      ? `Saíram ${formatarQuantidade(saiu.quantidade, crud.editando.unidade_medida)} em ${plural(saiu.expedicoes, 'expedição', 'expedições')} nos últimos ${dias} dias.`
      : `Nenhuma expedição nos últimos ${dias} dias.`

  const lugares = crud.meta.destaques
  const emUso = !lugares
    ? ''
    : lugares.em_uso >= lugares.limite && !crud.editando?.destaque
      ? `Os ${lugares.limite} lugares do painel estão em uso: tire o destaque de outro produto para marcar este.`
      : `${lugares.em_uso} de ${lugares.limite} lugares do painel em uso.`

  return ['Entra primeiro nos gráficos do painel.', quantoSaiu, emUso].filter(Boolean).join(' ')
})

watch(
  () => crud.form.ativo,
  (ativo) => {
    if (!ativo) crud.form.destaque = false
  },
)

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

async function alternarSituacao(produto) {
  await produtosApi.atualizar(produto.id, { ...produto, ativo: !produto.ativo })
  await crud.carregar()
}
</script>
<template>
  <section class="pilha pilha--md">
    <CabecalhoPagina
      titulo="Produtos"
      descricao="Produtos fabricados pela agroindústria."
    >
      <template v-if="auth.pode('cadastros.gerenciar')" #acoes>
        <button
          class="botao botao--primario"
          type="button"
          @click="crud.abrirCriacao()"
        >
          Novo produto
        </button>
      </template>
    </CabecalhoPagina>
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
        <h2>{{ plural(crud.paginacao.total, 'produto', 'produtos') }}</h2>
        <span class="secao-cab__meta">{{ crud.temFiltro ? 'com os filtros aplicados' : 'todos os cadastrados' }}</span>
      </div>
      <TabelaCadastro
        cabecalho-fixo
        :colunas-celular="3"
        :colunas="colunas"
        :linhas="crud.itens"
        :carregando="crud.carregando"
        :erro="crud.erroLista"
        :recarregar="crud.carregar"
        :tem-acoes="auth.pode('cadastros.gerenciar')"
        :mensagem-vazia="crud.temFiltro ? 'Nenhum resultado para os filtros aplicados.' : 'Nenhum produto cadastrado ainda.'"
      >
        <template #vazio>
          <button v-if="crud.temFiltro" class="botao botao--secundario" type="button" @click="crud.limparFiltros()">
            Limpar filtros
          </button>
          <button v-else-if="auth.pode('cadastros.gerenciar')" class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
            Cadastrar o primeiro produto
          </button>
        </template>
        <template #celula-nome="{ linha }">
          {{ linha.nome }}
          <span v-if="linha.destaque" class="etiqueta">em destaque</span>
        </template>
        <template #celula-total_lotes="{ linha }">
          <span class="numero">{{ linha.total_lotes }}</span>
        </template>
        <template #celula-ativo="{ linha }">
          <DistintivoSituacao :ativo="linha.ativo" />
        </template>
        <template #acoes="{ linha }">
          <AcoesDaLinha
            :rotulo="`produto ${linha.nome}`"
            :acoes="linha.acoes"
            :ativo="linha.ativo"
            @editar="crud.abrirEdicao(linha)"
            @alternar-situacao="alternarSituacao(linha)"
            @excluir="crud.pedirExclusao(linha)"
          />
        </template>
      </TabelaCadastro>
      <PaginacaoSimples
        v-model="crud.filtros.pagina"
        :ultima-pagina="crud.paginacao.ultimaPagina"
        :total="crud.paginacao.total"
      />
    </div>
    <ModalDialogo :aberto="crud.modalAberto" :titulo="crud.tituloForm" @fechar="crud.fecharModal()">
      <form id="form-produto" class="pilha pilha--sm" novalidate @submit.prevent="crud.salvar()">
        <ResumoErros
          v-if="crud.erroForm || Object.keys(crud.erros).length"
          :erros="crud.erros"
          :mensagem="crud.erroForm || 'Revise os campos destacados.'"
          seletor="#form-produto"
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
        <div class="campo-destaque">
          <div class="interruptor">
            <input
              id="produto-destaque"
              v-model="crud.form.destaque"
              type="checkbox"
              :disabled="!crud.form.ativo"
              :aria-invalid="Boolean(crud.erros.destaque)"
              aria-describedby="produto-destaque-ajuda"
            />
            <label for="produto-destaque">Destacar no painel</label>
          </div>
          <p id="produto-destaque-ajuda" class="campo__ajuda">{{ ajudaDoDestaque }}</p>
          <span v-if="crud.erros.destaque" class="campo__erro" role="alert">{{ crud.erros.destaque }}</span>
        </div>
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
          Este produto já foi usado em {{ plural(crud.itemParaExcluir.total_lotes, 'lote', 'lotes') }}. Nesse caso a
          exclusão não é permitida. Use <strong>Inativar</strong> para tirá-lo da lista sem perder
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

.interruptor label {
  cursor: pointer;
}

.interruptor input:disabled + label {
  color: var(--cinza-500);
  cursor: not-allowed;
}

.campo-destaque {
  display: grid;
  gap: var(--espaco-1);
}

.campo-destaque .campo__ajuda {
  padding-left: calc(20px + 0.6rem);
}
</style>
