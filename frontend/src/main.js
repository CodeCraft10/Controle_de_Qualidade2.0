import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-600.css';
import '@fontsource/inter/latin-700.css';
import './style.css';
import { cadastro } from './cadastros.js';
import { listaInspecoes } from './inspecoes.js';
import { ocorrencias } from './ocorrencias.js';
import { relatorio } from './relatorios.js';
import { entrar, sair, usuario, gestor } from './api.js';
import { escapar, mensagem, enviar } from './ui.js';

const app = document.querySelector('#app');
const marca = '<span class="marca"><b aria-hidden="true">✓</b> GP4 <small>Controle de Qualidade</small></span>';
const paginas = {
  painel: 'Painel', inspecoes: 'Inspeções', 'nao-conformidades': 'Não conformidades',
  produtos: 'Produtos', lotes: 'Lotes', criterios: 'Critérios', checklists: 'Checklists',
  inspetores: 'Inspetores', historico: 'Histórico', relatorios: 'Relatórios',
};
const cadastros = ['produtos', 'lotes', 'criterios', 'checklists', 'inspetores'];
const rotas = Object.fromEntries(cadastros.map((recurso) => [recurso, cadastro(recurso)]));
rotas.inspecoes = listaInspecoes();
rotas.historico = listaInspecoes(true);
rotas['nao-conformidades'] = ocorrencias;
rotas.painel = relatorio(true);
rotas.relatorios = relatorio(false);
let navegacao;
let avisoLogin = '';
let rotaAtual;

function respostasPendentes() {
  return app.querySelector('[data-respostas] [data-alterado], [data-respostas] [data-enviando], [data-finalizar][data-enviando]');
}

function confirmarSaida() {
  return !respostasPendentes() || confirm('Há respostas sendo editadas ou salvas. Deseja sair da inspeção?');
}

function ir(hash) {
  if (location.hash === hash) renderizar();
  else location.hash = hash;
}

function login(signal) {
  app.innerHTML = `<main class="entrada">
    <section class="entrada-marca">${marca}<h1>Acompanhe a qualidade de cada lote</h1><p>Inspeções, checklists e evidências em um só lugar.</p></section>
    <section class="entrada-form"><form>
      <h2>Entrar no sistema</h2><p>Use a conta cadastrada pela equipe.</p>
      <label>E-mail<input name="email" type="email" autocomplete="username" required></label>
      <label>Senha<input name="senha" type="password" autocomplete="current-password" required></label>
      <button>Entrar</button><p role="status">${escapar(avisoLogin)}</p>
    </form></section></main>`;
  app.querySelector('form').onsubmit = (evento) => {
    evento.preventDefault();
    enviar(evento.currentTarget, async (campos) => {
      await entrar(Object.fromEntries(campos), signal);
      if (!signal.aborted) ir(gestor() ? '#/painel' : '#/inspecoes');
    });
  };
}

function estrutura(pagina) {
  const grupos = [
    ['Operação', [gestor() && 'painel', 'inspecoes', 'nao-conformidades']],
    ['Cadastros', ['produtos', 'lotes', 'criterios', 'checklists', gestor() && 'inspetores']],
    ['Consultas', ['historico', gestor() && 'relatorios']],
  ];
  app.innerHTML = `<div class="estrutura"><aside id="menu">${marca}
    <nav aria-label="Menu principal">${grupos.map(([grupo, itens]) => `<p>${grupo}</p>${itens.filter(Boolean).map((item) =>
      `<a href="#/${item}" ${pagina === item ? 'aria-current="page"' : ''}>${paginas[item]}</a>`).join('')}`).join('')}</nav>
    </aside><div class="area"><header class="barra">
    <button type="button" class="secundario menu-botao" aria-controls="menu" aria-expanded="false">Menu</button>
    <span>${escapar(usuario().nome)} <small>${escapar(usuario().perfil)}</small></span>
    <button type="button" class="secundario" id="sair">Sair</button></header>
    <main id="conteudo" tabindex="-1"></main></div></div>`;
  app.querySelector('#sair').onclick = () => {
    if (confirmarSaida()) sair();
  };
  const botao = app.querySelector('.menu-botao');
  botao.onclick = () => {
    const aberto = app.querySelector('#menu').classList.toggle('aberto');
    botao.setAttribute('aria-expanded', String(aberto));
    if (aberto) app.querySelector('nav a')?.focus();
  };
  return app.querySelector('#conteudo');
}

async function renderizar() {
  if (usuario() && rotaAtual && rotaAtual !== location.hash && !confirmarSaida()) {
    history.replaceState(null, '', rotaAtual);
    return;
  }
  navegacao?.abort();
  navegacao = new AbortController();
  const { signal } = navegacao;
  if (!usuario()) {
    if (location.hash !== '#/login') history.replaceState(null, '', '#/login');
    login(signal);
    return;
  }
  const [pagina, id, extra, ...sobras] = location.hash.replace(/^#\/?/, '').split('/');
  if (!pagina || pagina === 'login') return ir(gestor() ? '#/painel' : '#/inspecoes');
  const conteudo = estrutura(pagina);
  rotaAtual = location.hash;
  conteudo.focus();
  window.scrollTo(0, 0);
  conteudo.innerHTML = '<p role="status">Carregando…</p>';
  try {
    if (['painel', 'relatorios', 'inspetores'].includes(pagina) && !gestor()) {
      throw new Error('Seu perfil não tem acesso a esta página.');
    }
    const numerico = (valor) => /^[1-9]\d*$/.test(valor);
    const novaOcorrencia = pagina === 'nao-conformidades' && id === 'nova' && numerico(extra);
    const novoCadastro = cadastros.includes(pagina) && id === 'novo';
    const temDetalhe = [...cadastros, 'inspecoes', 'nao-conformidades'].includes(pagina);
    if (!Object.hasOwn(paginas, pagina) || sobras.length ||
        (!novaOcorrencia && (extra !== undefined || (id !== undefined && !(novoCadastro || (temDetalhe && numerico(id))))))) {
      throw new Error('Página não encontrada.');
    }
    await rotas[pagina](conteudo, id, signal, extra);
  } catch (erro) {
    if (signal.aborted) return;
    conteudo.innerHTML = '<section class="card"><h1>Não foi possível abrir a página</h1><p role="status"></p><button>Tentar novamente</button></section>';
    mensagem(conteudo.querySelector('p'), erro.message, true);
    conteudo.querySelector('button').onclick = renderizar;
  }
}

window.addEventListener('hashchange', renderizar);
window.addEventListener('beforeunload', (evento) => {
  if (!respostasPendentes()) return;
  evento.preventDefault();
  evento.returnValue = '';
});
window.addEventListener('gp4:sair', (evento) => {
  avisoLogin = evento.detail;
  ir('#/login');
});
renderizar();
