import { readFileSync } from 'node:fs'

const fonte = readFileSync(new URL('../../src/router/index.js', import.meta.url), 'utf8')

export function rotaDoRoteador(nome) {
  const rota = new RegExp(`name: '${nome.replace('.', '\\.')}',((?:(?!name: ')[\\s\\S])*?)meta: \\{([^}]*)\\}`).exec(fonte)
  if (!rota) return null
  return { permissao: /permissao: '([^']+)'/.exec(rota[2])?.[1] ?? null }
}

export function rotasDaTela(caminho) {
  return [...fonte.matchAll(/name: '([^']+)',\s*component: \(\) => import\('@\/([^']+)'\),(?:\s*props: true,)?\s*meta: \{([^}]*)\}/g)]
    .filter(([, , componente]) => componente === caminho)
    .map(([, nome, , meta]) => ({ nome, permissao: /permissao: '([^']+)'/.exec(meta)?.[1] ?? null }))
}
