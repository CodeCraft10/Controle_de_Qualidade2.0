import { api, filtro, gestor } from './api.js';
import { escapar as e, cabecalho, tabela, selo, data, opcoes, enviar, mensagem, baixar, ativo } from './ui.js';

const situacoes = [
  { id: 'ABERTA', nome: 'Aberta' }, { id: 'EM_ANALISE', nome: 'Em análise' },
  { id: 'RESOLVIDA', nome: 'Resolvida' },
];
const severidades = [
  { id: 'BAIXA', nome: 'Baixa' }, { id: 'MEDIA', nome: 'Média' },
  { id: 'ALTA', nome: 'Alta' }, { id: 'CRITICA', nome: 'Crítica' },
];

export async function ocorrencias(root, id, signal, inspecaoId) {
  if (id === 'nova') return criar(root, inspecaoId, signal);
  if (id) return detalhe(root, id, signal);
  const registros = await api('/nao-conformidades', { signal });
  root.innerHTML = cabecalho('Não conformidades', 'Consulte ocorrências, tratamento e evidências.',
    '<a class="botao" href="#/inspecoes">Ver inspeções</a>') + `
    <section class="card"><div class="grade">
      <label>Buscar<input type="search" placeholder="Descrição ou número da inspeção"></label>
      <label>Situação<select><option value="">Todas</option>${opcoes(situacoes)}</select></label>
    </div><div data-lista></div></section>`;
  const busca = root.querySelector('input');
  const status = root.querySelector('select');
  const mostrar = () => {
    const termo = busca.value.trim().toLocaleLowerCase('pt-BR');
    const filtrados = registros.filter((item) =>
      (!status.value || item.status === status.value) &&
      `${item.descricao} ${item.inspecao_id}`.toLocaleLowerCase('pt-BR').includes(termo));
    root.querySelector('[data-lista]').innerHTML = tabela(['Descrição', 'Inspeção', 'Severidade', 'Situação', 'Fotos', ''],
      filtrados.map((item) => [e(item.descricao), `<a href="#/inspecoes/${e(item.inspecao_id)}">#${e(item.inspecao_id)}</a>`,
        selo(item.severidade), selo(item.status), e(item.total_evidencias), `<a href="#/nao-conformidades/${e(item.id)}">Detalhes</a>`]));
  };
  busca.oninput = mostrar;
  status.onchange = mostrar;
  mostrar();
}

async function criar(root, id, signal) {
  const inspecao = await api('/inspecoes/' + id, { signal });
  const respostas = inspecao.respostas.filter((item) => item.id && !ativo(item.conforme));
  root.innerHTML = cabecalho('Registrar não conformidade', 'Lote ' + inspecao.lote_codigo,
    `<a href="#/inspecoes/${e(id)}">Voltar à inspeção</a>`) + `
    <form class="card"><div class="grade">
      <label>Severidade<select name="severidade" required><option value="">Selecione</option>${opcoes(severidades)}</select></label>
      <label>Resposta relacionada<select name="resposta_id"><option value="">Sem vínculo específico</option>
        ${opcoes(respostas, null, (item) => item.criterio_nome)}</select></label>
    </div><label>Descrição<textarea name="descricao" maxlength="2000" required></textarea></label>
    <div class="acoes"><button>Registrar ocorrência</button></div><p role="status"></p></form>`;
  const form = root.querySelector('form');
  form.onsubmit = (evento) => {
    evento.preventDefault();
    enviar(form, async (campos) => {
      const dados = { ...Object.fromEntries(campos), inspecao_id: id };
      if (!dados.resposta_id) delete dados.resposta_id;
      const salvo = await api('/nao-conformidades', { metodo: 'POST', dados, signal });
      if (root.isConnected) location.hash = '#/nao-conformidades/' + salvo.id;
    });
  };
}

async function detalhe(root, id, signal) {
  const caminho = '/nao-conformidades/' + id;
  const item = await api(caminho, { signal });
  const urls = new Set();
  const limpar = () => urls.forEach((url) => URL.revokeObjectURL(url));
  signal.addEventListener('abort', limpar, { once: true });
  root.innerHTML = cabecalho('Não conformidade #' + id, 'Inspeção #' + item.inspecao_id,
    `<a href="#/inspecoes/${e(item.inspecao_id)}">Voltar à inspeção</a>`) + `
    <section class="card"><h2>Ocorrência</h2><p>${e(item.descricao)}</p>
    <div class="acoes">${selo(item.severidade)} ${selo(item.status)}</div><p>Registrada em ${e(data(item.criado_em))}</p>
    ${gestor() ? `<form data-status><div class="grade"><label>Situação<select name="status">
    ${opcoes(situacoes, item.status)}</select></label></div><div class="acoes"><button>Atualizar situação</button></div><p role="status"></p></form>` : ''}</section>
    <section class="card"><h2>Evidências</h2><form data-foto>
      <label>Foto<input type="file" name="arquivo" accept="image/jpeg,image/png,image/webp" required></label>
      <p>JPEG, PNG ou WebP. O limite de tamanho é definido no servidor.</p>
      <div class="acoes"><button>Enviar foto</button></div><p role="status"></p></form>
      <div class="grade" data-fotos>${item.evidencias.length ? item.evidencias.map((foto) => `<article class="foto">
        <h3>${e(foto.nome_original)}</h3><p>${e(data(foto.criado_em))}</p><div data-imagem></div>
        <div class="acoes"><button class="secundario" data-ver>Visualizar</button><button class="secundario" data-baixar>Baixar</button></div>
        <p role="status"></p></article>`).join('') : '<p>Nenhuma evidência anexada.</p>'}</div></section>`;
  function atualizar(form, sufixo, metodo, preparar) {
    form.onsubmit = (evento) => {
      evento.preventDefault();
      enviar(form, async (campos) => {
        await api(caminho + sufixo, { metodo, dados: preparar(campos), signal });
        if (signal.aborted) return;
        limpar();
        signal.removeEventListener('abort', limpar);
        await detalhe(root, id, signal);
        mensagem(root.querySelector(form.matches('[data-foto]') ? '[data-foto] p[role=status]' : '[data-status] p[role=status]'),
          form.matches('[data-foto]') ? 'Foto enviada.' : 'Situação atualizada.');
      });
    };
  }
  const formStatus = root.querySelector('[data-status]');
  if (formStatus) atualizar(formStatus, '/status', 'PATCH', Object.fromEntries);
  atualizar(root.querySelector('[data-foto]'), '/evidencias', 'POST', (campos) => {
    const foto = campos.get('arquivo');
    if (!foto?.size || (foto.type && !['image/jpeg', 'image/png', 'image/webp'].includes(foto.type))) {
      throw new Error('Escolha uma imagem JPEG, PNG ou WebP.');
    }
    return campos;
  });
  root.querySelectorAll('.foto').forEach((bloco, indice) => {
    const foto = item.evidencias[indice];
    const aviso = bloco.querySelector('[role="status"]');
    let blob;
    let exibida;
    async function abrir(botao, download) {
      botao.disabled = true;
      mensagem(aviso, 'Carregando foto…');
      try {
        blob ??= await api(caminho + '/evidencias/' + foto.id, { arquivo: true, signal });
        if (signal.aborted || !bloco.isConnected) return;
        if (download) baixar(blob, foto.nome_original);
        else if (!exibida) {
          const imagem = document.createElement('img');
          imagem.alt = 'Evidência: ' + foto.nome_original;
          imagem.src = URL.createObjectURL(blob);
          urls.add(imagem.src);
          bloco.querySelector('[data-imagem]').append(imagem);
          exibida = true;
        }
        mensagem(aviso, '');
      } catch (erro) {
        if (!signal.aborted) mensagem(aviso, erro.message, true);
      } finally {
        botao.disabled = false;
      }
    }
    bloco.querySelector('[data-ver]').onclick = (evento) => abrir(evento.currentTarget, false);
    bloco.querySelector('[data-baixar]').onclick = (evento) => abrir(evento.currentTarget, true);
  });
}
