<script setup>
import { computed, onMounted, ref } from 'vue'

import { usuariosApi } from '@/api/administracao'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import DistintivoSituacao from '@/components/ui/DistintivoSituacao.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useCrud } from '@/composables/useCrud'
import { plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useOpcoesStore } from '@/stores/opcoes'

const auth = useAuthStore()
const opcoes = useOpcoesStore()

const crud = useCrud({
  api: usuariosApi,
  rotuloItem: 'usuário',
  filtrosIniciais: { nivel: '' },
  formVazio: () => ({
    name: '',
    email: '',
    role: 'funcionario',
    ativo: true,
    password: '',
    password_confirmation: '',
  }),
})

const colunas = [
  { chave: 'nome', rotulo: 'Nome' },
  { chave: 'email', rotulo: 'E-mail' },
  { chave: 'nivel_rotulo', rotulo: 'Nível de acesso' },
  { chave: 'total_lotes', rotulo: 'Lotes', alinhamento: 'direita' },
  { chave: 'ativo', rotulo: 'Situação' },
]

const situacoes = [
  { valor: '', rotulo: 'Todos' },
  { valor: '1', rotulo: 'Somente ativos' },
  { valor: '0', rotulo: 'Somente desativados' },
]

const niveis = computed(() => [{ valor: '', rotulo: 'Todos' }, ...opcoes.niveis])

const confirmando = ref(false)

function ehEuMesmo(usuario) {
  return usuario.id === auth.usuario?.id
}

const editandoASiMesmo = computed(
  () => crud.editando !== null && ehEuMesmo(crud.editando),
)

function rotuloDoNivel(valor) {
  return opcoes.niveis.find((nivel) => nivel.valor === valor)?.rotulo ?? valor
}

function editar(usuario) {
  crud.abrirEdicao({
    ...usuario,
    name: usuario.nome,
    role: usuario.nivel,
    password: '',
    password_confirmation: '',
  })
}

const mudancas = computed(() => {
  const anterior = crud.editando
  if (!anterior) return []

  const lista = []
  if (crud.form.role !== anterior.nivel) {
    lista.push(`O nível de acesso muda de ${anterior.nivel_rotulo} para ${rotuloDoNivel(crud.form.role)}.`)
  }
  if (anterior.ativo && !crud.form.ativo) {
    lista.push('A pessoa fica desativada e não consegue mais entrar no sistema.')
  }
  if (crud.form.password) {
    lista.push('A senha é trocada pela nova.')
  }
  return lista
})

function salvar() {
  if (mudancas.value.length && !confirmando.value) {
    confirmando.value = true
    return
  }
  confirmando.value = false
  crud.salvar()
}

function fecharFormulario() {
  confirmando.value = false
  crud.fecharModal()
}

onMounted(() => {
  opcoes.carregar()
  crud.carregar()
})
</script>
<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Usuários</h1>
        <p class="texto-secundario">Quem acessa o sistema e com qual nível de acesso.</p>
        <ComoFunciona>
          <p>
            Cada pessoa tem o próprio login. O nível vem da conta: funcionário registra entradas,
            lotes e saídas e corrige só o que registrou no mesmo dia; gerente também exclui, vê
            custos, painel e relatórios e cuida dos cadastros; administrador também cuida dos
            usuários e dos dados da empresa.
          </p>
          <p>
            Usuários não são excluídos, apenas desativados, porque cada registro guarda quem o
            fez. Mudar o nível, desativar ou trocar a senha encerra os acessos abertos da pessoa.
          </p>
        </ComoFunciona>
      </div>
      <button class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
        Novo usuário
      </button>
    </header>
    <BarraFiltros
      :ativos="[crud.filtros.nivel, crud.filtros.ativo].filter(Boolean).length"
      :pode-limpar="crud.temFiltro"
      @limpar="crud.limparFiltros()"
    >
      <template #principal>
        <CampoTexto
          v-model="crud.filtros.busca"
          rotulo="Buscar por nome ou e-mail"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
      <CampoSelecao v-model="crud.filtros.nivel" rotulo="Nível de acesso" :opcoes="niveis" />
      <CampoSelecao v-model="crud.filtros.ativo" rotulo="Situação" :opcoes="situacoes" />
    </BarraFiltros>
    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(crud.paginacao.total, 'usuário', 'usuários') }}</h2>
        <span class="secao-cab__meta">{{ crud.temFiltro ? 'com os filtros aplicados' : 'todos com acesso à conta' }}</span>
      </div>
      <TabelaCadastro
        :colunas="colunas"
        :linhas="crud.itens"
        :carregando="crud.carregando"
        :erro="crud.erroLista"
        :recarregar="crud.carregar"
        tem-acoes
        :mensagem-vazia="crud.temFiltro ? 'Nenhum resultado para os filtros aplicados.' : 'Nenhum usuário encontrado.'"
      >
        <template #vazio>
          <button v-if="crud.temFiltro" class="botao botao--secundario" type="button" @click="crud.limparFiltros()">
            Limpar filtros
          </button>
        </template>
        <template #celula-nome="{ linha }">
          {{ linha.nome }}
          <span v-if="ehEuMesmo(linha)" class="etiqueta">você</span>
        </template>
        <template #celula-total_lotes="{ linha }">
          <span class="numero">{{ linha.total_lotes }}</span>
        </template>
        <template #celula-ativo="{ linha }">
          <DistintivoSituacao :ativo="linha.ativo" />
        </template>
        <template #acoes="{ linha }">
          <button class="botao-link" type="button" @click="editar(linha)">
            Editar
          </button>
          <button
            v-if="!ehEuMesmo(linha) && linha.ativo"
            class="botao-link botao-link--perigo"
            type="button"
            @click="crud.pedirExclusao(linha)"
          >
            Desativar
          </button>
        </template>
      </TabelaCadastro>
      <PaginacaoSimples
        v-model="crud.filtros.pagina"
        :ultima-pagina="crud.paginacao.ultimaPagina"
        :total="crud.paginacao.total"
      />
    </div>
    <ModalDialogo
      :aberto="crud.modalAberto"
      :titulo="confirmando ? 'Confirmar as mudanças' : crud.tituloForm"
      @fechar="fecharFormulario"
    >
      <div v-if="confirmando" class="pilha pilha--sm">
        <p>Confira o que muda para <strong>{{ crud.form.name }}</strong>:</p>
        <ul class="mudancas">
          <li v-for="mudanca in mudancas" :key="mudanca">{{ mudanca }}</li>
        </ul>
        <p class="alerta alerta--info">
          Os acessos abertos dessa pessoa em qualquer aparelho são encerrados. Ela precisa entrar
          de novo para continuar.
        </p>
      </div>
      <form
        v-show="!confirmando"
        id="form-usuario"
        class="pilha pilha--sm"
        novalidate
        @submit.prevent="salvar"
      >
        <p v-if="crud.erroForm" class="alerta alerta--erro" role="alert">{{ crud.erroForm }}</p>
        <CampoTexto
          v-model="crud.form.name"
          rotulo="Nome"
          :limite-caracteres="LIMITES.NOME"
          obrigatorio
          :erro="crud.erros.name"
        />
        <CampoTexto
          v-model="crud.form.email"
          rotulo="E-mail"
          tipo="email"
          :limite-caracteres="LIMITES.EMAIL"
          autocomplete="off"
          obrigatorio
          :erro="crud.erros.email"
        />
        <CampoSelecao
          v-model="crud.form.role"
          rotulo="Nível de acesso"
          obrigatorio
          :opcoes="opcoes.niveis"
          :erro="crud.erros.role"
          :ajuda="
            editandoASiMesmo
              ? 'Ninguém muda o próprio nível de acesso. Peça a outro administrador.'
              : 'Funcionário registra e corrige só o que fez no dia; gerente também exclui e vê custos; administrador também cuida dos usuários.'
          "
        />
        <CampoTexto
          v-model="crud.form.password"
          :rotulo="crud.editando ? 'Nova senha' : 'Senha'"
          tipo="password"
          autocomplete="new-password"
          :obrigatorio="!crud.editando"
          :erro="crud.erros.password"
          :ajuda="
            crud.editando
              ? 'Para redefinir a senha, digite a nova aqui. Em branco, a senha atual continua.'
              : 'Pelo menos 8 caracteres, com letras e números.'
          "
        />
        <CampoTexto
          v-model="crud.form.password_confirmation"
          rotulo="Confirmar senha"
          tipo="password"
          autocomplete="new-password"
          :obrigatorio="!crud.editando"
        />
        <label v-if="!editandoASiMesmo" class="interruptor">
          <input v-model="crud.form.ativo" type="checkbox" />
          <span>Usuário ativo (pode entrar no sistema)</span>
        </label>
        <p v-if="crud.erros.ativo" class="campo__erro" role="alert">{{ crud.erros.ativo }}</p>
      </form>
      <template #acoes>
        <button
          class="botao botao--secundario"
          type="button"
          @click="confirmando ? (confirmando = false) : fecharFormulario()"
        >
          {{ confirmando ? 'Voltar' : 'Cancelar' }}
        </button>
        <button
          class="botao botao--primario"
          type="submit"
          form="form-usuario"
          :disabled="crud.salvando"
        >
          {{ crud.salvando ? 'Salvando…' : confirmando ? 'Confirmar' : 'Salvar' }}
        </button>
      </template>
    </ModalDialogo>
    <ModalDialogo
      :aberto="Boolean(crud.itemParaExcluir)"
      titulo="Desativar usuário"
      largura-maxima="460px"
      @fechar="crud.cancelarExclusao()"
    >
      <div class="pilha pilha--sm">
        <p v-if="crud.erroExclusao" class="alerta alerta--erro" role="alert">
          {{ crud.erroExclusao }}
        </p>
        <p>
          Desativar <strong>{{ crud.itemParaExcluir?.nome }}</strong>?
        </p>
        <p class="alerta alerta--info">
          A pessoa deixa de entrar no sistema imediatamente e as sessões abertas caem. Os
          lotes que ela registrou ({{ crud.itemParaExcluir?.total_lotes ?? 0 }}) continuam
          intactos, com o nome dela preservado no histórico.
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
          {{ crud.excluindo ? 'Desativando…' : 'Desativar' }}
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
  max-width: 62ch;
}


.mudancas {
  display: grid;
  gap: var(--espaco-2);
  margin: 0;
  padding-left: 1.25rem;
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

@media (max-width: 720px) {
  .filtros {
    grid-template-columns: 1fr;
  }

  .cabecalho .botao {
    width: 100%;
  }
}
</style>
