import {
  BarElement,
  CategoryScale,
  Chart as ChartJS,
  Filler,
  Legend,
  LineElement,
  LinearScale,
  PointElement,
  Tooltip,
} from 'chart.js'

ChartJS.register(
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  BarElement,
  Filler,
  Tooltip,
  Legend,
)

const estilo = typeof document === 'undefined' ? null : getComputedStyle(document.documentElement)

function token(nome, reserva) {
  return estilo?.getPropertyValue(nome).trim() || reserva
}

export function transparente(cor, alfa) {
  const hex = cor.replace('#', '')
  const n = parseInt(hex.length === 3 ? [...hex].map((c) => c + c).join('') : hex, 16)
  return `rgba(${n >> 16}, ${(n >> 8) & 255}, ${n & 255}, ${alfa})`
}

export const cores = {
  serie: token('--verde-700', '#1f6b3b'),
}

export const grade = token('--cinza-100', '#eceeed')
export const textoEixo = token('--cinza-500', '#5b625e')

export { ChartJS }
