const base = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '');
let sessao = null;

export const usuario = () => sessao?.usuario;
export const gestor = () => ['ADMIN', 'GESTOR'].includes(usuario()?.perfil);
export const admin = () => usuario()?.perfil === 'ADMIN';

export function sair(mensagem = '') {
  sessao = null;
  window.dispatchEvent(new CustomEvent('gp4:sair', { detail: mensagem }));
}

export async function api(caminho, { metodo = 'GET', dados, arquivo = false, signal } = {}) {
  const atual = sessao;
  const headers = {};
  const formulario = dados instanceof FormData;
  if (atual) headers.Authorization = 'Bearer ' + atual.token;
  if (dados !== undefined && !formulario) headers['Content-Type'] = 'application/json';

  const limite = AbortSignal.timeout(30000);
  let resposta;
  try {
    resposta = await fetch(base + caminho, {
      method: metodo,
      headers,
      signal: signal ? AbortSignal.any([limite, signal]) : limite,
      body: dados === undefined || formulario ? dados : JSON.stringify(dados),
    });
  } catch (erro) {
    if (signal?.aborted) throw erro;
    throw new Error(limite.aborted ? 'A API demorou para responder.' : 'Não foi possível conectar à API.');
  }

  if (!resposta.ok) {
    const corpo = await resposta.json().catch(() => ({}));
    if (resposta.status === 401 && atual && atual === sessao) {
      sair('A sessão expirou. Entre novamente.');
    }
    throw Object.assign(new Error(corpo.mensagem || 'Não foi possível concluir a operação.'), {
      status: resposta.status,
    });
  }

  if (resposta.status === 204) return null;
  return arquivo ? resposta.blob() : resposta.json();
}

export async function entrar(dados, signal) {
  const resultado = await api('/auth/login', { metodo: 'POST', dados, signal });
  if (!signal?.aborted) sessao = resultado;
}

export function filtro(caminho, valores) {
  const parametros = new URLSearchParams();
  for (const [chave, valor] of Object.entries(valores)) {
    if (valor !== '' && valor != null) parametros.set(chave, valor);
  }
  return parametros.size ? caminho + '?' + parametros : caminho;
}
