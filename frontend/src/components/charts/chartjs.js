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

/**
 * Registro único dos componentes do Chart.js usados no painel.
 *
 * O Chart.js 4 é modular: sem registrar, o gráfico renderiza vazio e sem erro
 * no console, o que é difícil de diagnosticar. Registrar num só lugar evita
 * que um gráfico novo apareça em branco por esquecimento.
 */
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

/** Paleta alinhada ao design system, para os gráficos falarem a mesma língua. */
export const cores = {
  verde: '#1f6b3b',
  verdeClaro: 'rgba(46, 139, 79, 0.18)',
  azul: '#175cd3',
  azulClaro: 'rgba(23, 92, 211, 0.18)',
  laranja: '#b45309',
  laranjaClaro: 'rgba(180, 83, 9, 0.18)',
  cinza: '#6b7c73',
}

export const grade = '#d3dbd6'
export const textoEixo = '#3f5148'

export { ChartJS }
