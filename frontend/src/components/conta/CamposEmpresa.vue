<script setup>
import { computed, ref, watch } from 'vue'

import { buscarEnderecoPorCep } from '@/api/conta'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import { cnpjValido } from '@/composables/useMascara'

const empresa = defineModel({ type: Object, required: true })

const props = defineProps({
  grupo: { type: String, default: 'todos' },
  erros: { type: Object, default: () => ({}) },
  opcoes: { type: Object, default: () => ({ ufs: [], orgaos_de_registro: [] }) },
})

const mostrarIdentificacao = computed(() => props.grupo === 'todos' || props.grupo === 'identificacao')
const mostrarEndereco = computed(() => props.grupo === 'todos' || props.grupo === 'endereco')

const opcoesUf = computed(() => props.opcoes.ufs.map((uf) => ({ valor: uf, rotulo: uf })))
const opcoesOrgao = computed(() => props.opcoes.orgaos_de_registro)

const avisoCnpj = computed(() => {
  const valor = empresa.value.cnpj ?? ''
  if (props.erros.cnpj) return ''
  if (valor.replace(/[^0-9A-Za-z]/g, '').length < 14) return ''
  return cnpjValido(valor) ? '' : 'Os dígitos verificadores não conferem. Confira o CNPJ.'
})

const situacaoCep = ref('')
const preenchidosPeloCep = ref(new Set())

watch(
  () => empresa.value.cep,
  async (cep) => {
    const digitos = String(cep ?? '').replace(/\D/g, '')
    if (digitos.length !== 8) {
      situacaoCep.value = ''
      return
    }

    situacaoCep.value = 'Buscando o endereço deste CEP…'
    const endereco = await buscarEnderecoPorCep(digitos)

    if (String(empresa.value.cep ?? '').replace(/\D/g, '') !== digitos) return

    if (!endereco) {
      situacaoCep.value = ''
      return
    }

    for (const campo of ['logradouro', 'bairro', 'municipio', 'uf']) {
      const atual = empresa.value[campo]
      if (endereco[campo] && (!atual || preenchidosPeloCep.value.has(campo))) {
        empresa.value[campo] = endereco[campo]
        preenchidosPeloCep.value.add(campo)
      }
    }

    situacaoCep.value = 'Endereço preenchido pelo CEP. Confira e informe o número.'
  },
)
</script>

<template>
  <div class="campos-empresa">
    <fieldset v-if="mostrarIdentificacao" class="grupo">
      <legend class="grupo__titulo">Identificação</legend>
      <div class="grade">
        <CampoTexto
          v-model="empresa.razao_social"
          class="grade__inteira"
          rotulo="Razão social"
          obrigatorio
          autocomplete="organization"
          :limite-caracteres="150"
          :erro="erros.razao_social"
        />
        <CampoTexto
          v-model="empresa.nome_fantasia"
          rotulo="Nome fantasia"
          :limite-caracteres="150"
          ajuda="É o nome que aparece no sistema e nos documentos."
          :erro="erros.nome_fantasia"
        />
        <CampoTexto
          v-model="empresa.cnpj"
          rotulo="CNPJ"
          obrigatorio
          mascara="cnpj"
          placeholder="00.000.000/0000-00"
          :erro="erros.cnpj || avisoCnpj"
        />
        <CampoTexto
          v-model="empresa.inscricao_estadual"
          rotulo="Inscrição estadual"
          :limite-caracteres="20"
          :erro="erros.inscricao_estadual"
        />
        <div class="grade__vazio" aria-hidden="true" />
        <CampoSelecao
          v-model="empresa.registro_orgao"
          rotulo="Registro sanitário"
          placeholder="Sem registro"
          :opcoes="opcoesOrgao"
          ajuda="MAPA para polpas e bebidas, SIF/SIE/SIM para laticínios."
          :erro="erros.registro_orgao"
        />
        <CampoTexto
          v-model="empresa.registro_numero"
          rotulo="Número do registro"
          :obrigatorio="Boolean(empresa.registro_orgao)"
          :limite-caracteres="40"
          :erro="erros.registro_numero"
        />
      </div>
    </fieldset>

    <fieldset v-if="mostrarEndereco" class="grupo">
      <legend class="grupo__titulo">Endereço</legend>
      <div class="grade">
        <CampoTexto
          v-model="empresa.cep"
          rotulo="CEP"
          obrigatorio
          mascara="cep"
          autocomplete="postal-code"
          placeholder="00000-000"
          :erro="erros.cep"
        />
        <p class="situacao-cep" aria-live="polite">{{ situacaoCep }}</p>
        <CampoTexto
          v-model="empresa.logradouro"
          class="grade__inteira"
          rotulo="Logradouro"
          obrigatorio
          autocomplete="address-line1"
          :limite-caracteres="150"
          :erro="erros.logradouro"
        />
        <CampoTexto
          v-model="empresa.numero"
          rotulo="Número"
          obrigatorio
          :limite-caracteres="20"
          ajuda="Use S/N ou km, se for o caso."
          :erro="erros.numero"
        />
        <CampoTexto
          v-model="empresa.complemento"
          rotulo="Complemento"
          autocomplete="address-line2"
          :limite-caracteres="80"
          :erro="erros.complemento"
        />
        <CampoTexto
          v-model="empresa.bairro"
          rotulo="Bairro"
          obrigatorio
          :limite-caracteres="80"
          :erro="erros.bairro"
        />
        <CampoTexto
          v-model="empresa.municipio"
          rotulo="Município"
          obrigatorio
          autocomplete="address-level2"
          :limite-caracteres="80"
          :erro="erros.municipio"
        />
        <CampoSelecao
          v-model="empresa.uf"
          rotulo="UF"
          obrigatorio
          placeholder="Escolha"
          :opcoes="opcoesUf"
          :erro="erros.uf"
        />
      </div>
    </fieldset>

    <fieldset v-if="mostrarEndereco" class="grupo">
      <legend class="grupo__titulo">Contato e responsável técnico</legend>
      <div class="grade">
        <CampoTexto
          v-model="empresa.telefone"
          rotulo="Telefone"
          mascara="telefone"
          autocomplete="tel"
          placeholder="(00) 00000-0000"
          :erro="erros.telefone"
        />
        <CampoTexto
          v-model="empresa.email"
          rotulo="E-mail da empresa"
          tipo="email"
          inputmode="email"
          :erro="erros.email"
        />
        <CampoTexto
          v-model="empresa.responsavel_tecnico"
          rotulo="Responsável técnico"
          :limite-caracteres="150"
          :erro="erros.responsavel_tecnico"
        />
        <CampoTexto
          v-model="empresa.responsavel_registro"
          rotulo="Registro profissional"
          placeholder="CRQ, CRN, CRMV…"
          :limite-caracteres="40"
          :erro="erros.responsavel_registro"
        />
      </div>
    </fieldset>
  </div>
</template>

<style scoped>
.campos-empresa {
  display: flex;
  flex-direction: column;
  gap: 1.75rem;
}

.grupo {
  margin: 0;
  padding: 0;
  border: 0;
  min-width: 0;
}

.grupo__titulo {
  margin-bottom: 0.9rem;
  padding: 0;
  font-size: var(--tipo-corpo);
  font-weight: 700;
  color: var(--cinza-900);
}

.grade {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.25rem;
}

.grade__inteira {
  grid-column: 1 / -1;
}

.situacao-cep {
  align-self: end;
  min-height: 1.5rem;
  margin: 0 0 0.75rem;
  font-size: var(--tipo-rotulo);
  color: var(--verde-700);
}

@media (max-width: 640px) {
  .grade {
    grid-template-columns: 1fr;
  }

  .grade__vazio,
  .situacao-cep:empty {
    display: none;
  }
}
</style>
