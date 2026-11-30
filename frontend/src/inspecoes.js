import { api, filtro, gestor, usuario } from './api.js';
import { escapar as e, ativo, rotulo, cabecalho, tabela, opcoes, selo, data, enviar, mensagem } from './ui.js';

export function periodo() {
  return '<label>Data inicial<input type="date" name="de"></label><label>Data final<input type="date" name="ate"></label>';
}

export function validarPeriodo({ de, ate }) {
  if (de && ate && de > ate) throw new Error('A data inicial deve vir antes da data final.');
}

export function listaInspecoes(historico = false) {
  return async (root, id, signal) => {
    if (id && !historico) return detalhe(root, id, signal);
    const [lotes, checklists, inspetores] = await Promise.all([
      api(gestor() ? '/lotes?todos=true' : '/lotes', { signal }),
      historico ? [] : api('/checklists', { signal }),
      gestor() ? api('/usuarios?perfil=INSPETOR', { signal }) : [],
    ]);
    const voltar = historico ? '' : '<button type="button" data-nova>Nova inspeção</button>';
    root.innerHTML = cabecalho(historico ? 'Histórico de inspeções' : 'Inspeções',
      historico ? 'Consulte inspeções por lote, situação e período.' : 'Abra uma inspeção ou continue um checklist.', voltar) + `
      ${!historico ? `<form data-abertura class="card" hidden><h2>Abrir inspeção</h2><div class="grade">
        <label>Lote<select name="lote_id" required><option value="">Selecione</option>${opcoes(lotes.filter((lote) => ativo(lote.ativo) && ['PENDENTE', 'INSPECIONADO'].includes(lote.status)), null, (lote) => lote.codigo + ' · ' + lote.produto_nome)}</select></label>
        <label>Checklist<select name="checklist_id" required><option value="">Selecione</option>${opcoes(checklists)}</select></label>
        ${gestor() ? `<label>Inspetor<select name="inspetor_id" required><option value="">Selecione</option>${opcoes(inspetores.filter((item) => ativo(item.ativo)))}</select></label>` : `<p>Inspetor: ${e(usuario().nome)}</p>`}
        <label>Observação<textarea name="observacao" maxlength="2000"></textarea></label></div>
        <div class="acoes"><button>Iniciar inspeção</button></div><p role="status"></p></form>` : ''}
      <form data-filtros class="card"><div class="grade">
        <label>Lote<select name="lote_id"><option value="">Todos</option>${opcoes(lotes, null, (lote) => lote.codigo + ' · ' + lote.produto_nome)}</select></label>
        ${gestor() ? `<label>Inspetor<select name="inspetor_id"><option value="">Todos</option>${opcoes(inspetores)}</select></label>` : ''}
        <label>Situação<select name="status"><option value="">Todas</option><option value="EM_ANDAMENTO">Em andamento</option><option value="FINALIZADA">Finalizada</option></select></label>
        ${periodo()}</div><div class="acoes"><button>Filtrar</button></div><p role="status"></p></form>
      <section class="card" data-resultados aria-live="polite"></section>`;
    const abertura = root.querySelector('[data-abertura]');
    if (abertura) {
      root.querySelector('[data-nova]').onclick = () => {
        abertura.hidden = !abertura.hidden;
        if (!abertura.hidden) abertura.querySelector('select').focus();
      };
      abertura.onsubmit = (evento) => {
        evento.preventDefault();
        enviar(abertura, async (campos) => {
          const registro = await api('/inspecoes', { metodo: 'POST', dados: Object.fromEntries(campos), signal });
          if (root.isConnected) location.hash = '#/inspecoes/' + registro.id;
        });
      };
    }

    const form = root.querySelector('[data-filtros]');
    const resultados = root.querySelector('[data-resultados]');
    let filtros = {};
    let vez = 0;
    async function carregar(pagina = 1) {
      const atual = ++vez;
      resultados.innerHTML = '<p role="status">Carregando inspeções…</p>';
      try {
        const lista = await api(filtro('/inspecoes', { ...filtros, pagina, limite: 15 }), { signal });
        if (atual !== vez) return;
        const paginas = Math.max(1, Math.ceil(lista.total / lista.limite));
        resultados.innerHTML = tabela(['Lote', 'Produto', 'Inspetor', 'Início', 'Situação', ''],
          lista.dados.map((item) => [e(item.lote_codigo), e(item.produto_nome), e(item.inspetor_nome),
            e(data(item.iniciada_em)), selo(item.status), `<a href="#/inspecoes/${e(item.id)}">Abrir</a>`])) + `
          <div class="acoes"><button class="secundario" data-anterior ${pagina === 1 ? 'disabled' : ''}>Anterior</button>
          <span>Página ${pagina} de ${paginas} · ${e(lista.total)} registro(s)</span>
          <button class="secundario" data-proxima ${pagina >= paginas ? 'disabled' : ''}>Próxima</button></div>`;
        resultados.querySelector('[data-anterior]').onclick = () => carregar(pagina - 1);
        resultados.querySelector('[data-proxima]').onclick = () => carregar(pagina + 1);
      } catch (erro) {
        if (signal.aborted || atual !== vez) return;
        resultados.innerHTML = '<p role="status"></p><button type="button">Tentar novamente</button>';
        mensagem(resultados.querySelector('p'), erro.message, true);
        resultados.querySelector('button').onclick = () => carregar(pagina);
      }
    }
    form.onsubmit = (evento) => {
      evento.preventDefault();
      enviar(form, async (campos) => {
        const novos = Object.fromEntries(campos);
        validarPeriodo(novos);
        filtros = novos;
        await carregar();
        mensagem(form.querySelector('p'), '');
      });
    };
    await carregar();
  };
}

function valorResposta(resposta) {
  if (resposta.tipo === 'BOOLEANO') return resposta.valor_booleano == null ? '' : String(ativo(resposta.valor_booleano));
  if (resposta.tipo === 'NUMERICO') return resposta.valor_numerico ?? '';
  return resposta.valor_texto ?? '';
}

function campoResposta(item) {
  const valor = valorResposta(item);
  let entrada = `<textarea name="valor" maxlength="2000" required>${e(valor)}</textarea>`;
  if (item.tipo === 'NUMERICO') entrada = `<input name="valor" type="number" step="any" value="${e(valor)}" required>`;
  if (item.tipo === 'BOOLEANO') entrada = `<select name="valor" required><option value="">Selecione</option>
    <option value="true" ${valor === 'true' ? 'selected' : ''}>Sim</option>
    <option value="false" ${valor === 'false' ? 'selected' : ''}>Não</option></select>`;
  return `<label>Valor${entrada}</label>`;
}

async function detalhe(root, id, signal) {
  const inspecao = await api('/inspecoes/' + id, { signal });
  const [checklist, ocorrencias] = await Promise.all([
    api('/checklists/' + inspecao.checklist_id, { signal }),
    api(filtro('/nao-conformidades', { inspecao_id: id }), { signal }),
  ]);
  const editavel = inspecao.status === 'EM_ANDAMENTO';
  const itens = inspecao.respostas.map((resposta) => ({
    ...resposta,
    itemId: resposta.checklist_item_id ?? checklist.itens.find((item) => item.ordem === resposta.ordem)?.id,
  }));
  root.innerHTML = cabecalho('Inspeção do lote ' + inspecao.lote_codigo, inspecao.produto_nome,
    '<a href="#/inspecoes">Voltar às inspeções</a>') + `
    <section class="card"><h2>${e(inspecao.checklist_nome)}</h2>${selo(inspecao.status)}
    <dl class="grade"><div><dt>Inspetor</dt><dd>${e(inspecao.inspetor_nome)}</dd></div>
    <div><dt>Início</dt><dd>${e(data(inspecao.iniciada_em))}</dd></div>
    <div><dt>Conclusão</dt><dd>${e(data(inspecao.finalizada_em))}</dd></div></dl>
    ${inspecao.observacao ? `<p>${e(inspecao.observacao)}</p>` : ''}
    <p data-progresso></p></section>
    <div data-respostas></div>
    ${editavel ? `<section class="card"><h2>Finalizar inspeção</h2>
      <p>Confira as respostas salvas antes de concluir o checklist. A conclusão registra o lote como inspecionado.</p>
      <button type="button" data-revisar>Revisar respostas</button><p data-erro role="status"></p>
      <form data-finalizar hidden><ul></ul><label class="check"><input type="checkbox" required> Conferi as respostas.</label>
      <div class="acoes"><button>Confirmar finalização</button></div><p role="status"></p></form></section>` : ''}
    <section class="card"><h2>Não conformidades</h2>
      ${tabela(['Descrição', 'Severidade', 'Situação'], ocorrencias.map((item) => [
        `<a href="#/nao-conformidades/${e(item.id)}">${e(item.descricao)}</a>`, selo(item.severidade), selo(item.status),
      ]))}
      <div class="acoes"><a class="botao secundario" href="#/nao-conformidades/nova/${e(id)}">Registrar não conformidade</a></div>
    </section>`;

  const respostas = root.querySelector('[data-respostas]');
  const finalizacao = root.querySelector('[data-finalizar]');
  const pendentes = () => itens.filter((item) => ativo(item.obrigatorio) && !item.id);
  const atualizar = () => {
    const total = pendentes().length;
    root.querySelector('[data-progresso]').textContent = `${itens.filter((item) => item.id).length} de ${itens.length} respostas salvas · ${total} obrigatória(s) pendente(s)`;
  };
  atualizar();
  for (const item of itens) {
    const limites = item.tipo === 'NUMERICO' && (item.valor_minimo != null || item.valor_maximo != null);
    const bloco = document.createElement('section');
    bloco.className = 'card';
    bloco.innerHTML = `<h2>${e(item.criterio_nome)}</h2>
      <p>${e(rotulo(item.tipo))} · ${ativo(item.obrigatorio) ? 'Obrigatório' : 'Opcional'}</p>
      <p data-resultado></p>
      ${editavel ? `<form><div class="grade">${campoResposta(item)}
      ${limites ? `<p>Limites: ${e(item.valor_minimo ?? 'sem mínimo')} a ${e(item.valor_maximo ?? 'sem máximo')}. A API verifica a conformidade.</p>` :
        `<label>Conformidade<select name="conforme" required><option value="">Selecione</option>
        <option value="true" ${item.id && ativo(item.conforme) ? 'selected' : ''}>Conforme</option>
        <option value="false" ${item.id && !ativo(item.conforme) ? 'selected' : ''}>Não conforme</option></select></label>`}
      <label>Observação<textarea name="observacao" maxlength="2000">${e(item.observacao)}</textarea></label></div>
      <div class="acoes"><button>Salvar resposta</button></div><p role="status"></p></form>` :
        `<p>Valor: ${e(item.tipo === 'BOOLEANO' && item.id ? ativo(item.valor_booleano) ? 'Sim' : 'Não' : valorResposta(item) || '—')}</p>
        <p>Observação: ${e(item.observacao || '—')}</p>`}`;
    const resultado = bloco.querySelector('[data-resultado]');
    const mostrar = () => { resultado.innerHTML = selo(item.id ? ativo(item.conforme) ? 'CONFORME' : 'NÃO_CONFORME' : 'PENDENTE'); };
    mostrar();
    respostas.append(bloco);
    const form = bloco.querySelector('form');
    if (!form) continue;
    form.oninput = () => {
      form.dataset.alterado = 'true';
      finalizacao.hidden = true;
    };
    form.onsubmit = (evento) => {
      evento.preventDefault();
      finalizacao.hidden = true;
      enviar(form, async (campos) => {
        if (!item.itemId) throw new Error('Não foi possível identificar o item do checklist.');
        const controles = [...form.querySelectorAll('input, textarea, select')];
        controles.forEach((campo) => { campo.disabled = true; });
        try {
          let valor = campos.get('valor');
          if (item.tipo === 'BOOLEANO') valor = valor === 'true';
          if (item.tipo === 'NUMERICO') valor = Number(valor);
          const dados = { valor, observacao: campos.get('observacao') };
          if (!limites) dados.conforme = campos.get('conforme') === 'true';
          const salva = await api(`/inspecoes/${id}/respostas/${item.itemId}`, { metodo: 'PUT', dados, signal });
          Object.assign(item, salva);
          delete form.dataset.alterado;
          atualizar();
          mostrar();
          mensagem(form.querySelector('[role="status"]'), 'Resposta salva.');
        } finally {
          controles.forEach((campo) => { campo.disabled = false; });
        }
      });
    };
  }
  if (!editavel) return;
  const erro = root.querySelector('[data-erro]');
  const alterados = () => respostas.querySelector('[data-alterado], [data-enviando]');
  root.querySelector('[data-revisar]').onclick = () => {
    if (alterados() || pendentes().length) {
      mensagem(erro, 'Salve as alterações e responda todos os itens obrigatórios.', true);
      return;
    }
    mensagem(erro, '');
    finalizacao.hidden = false;
    finalizacao.reset();
    finalizacao.querySelector('ul').innerHTML = itens.map((item) =>
      `<li>${e(item.criterio_nome)} · ${item.id ? ativo(item.conforme) ? 'Conforme' : 'Não conforme' : 'Sem resposta'}</li>`).join('');
    finalizacao.querySelector('input').focus();
  };
  finalizacao.onsubmit = (evento) => {
    evento.preventDefault();
    enviar(finalizacao, async () => {
      if (alterados() || pendentes().length) throw new Error('Revise as respostas antes de finalizar.');
      const controles = [...respostas.querySelectorAll('input, textarea, select, button')];
      controles.forEach((campo) => { campo.disabled = true; });
      try {
        await api('/inspecoes/' + id + '/finalizar', { metodo: 'POST', signal });
        if (root.isConnected) await detalhe(root, id, signal);
      } finally {
        controles.forEach((campo) => { campo.disabled = false; });
      }
    });
  };
}
