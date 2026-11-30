import { api, filtro } from './api.js';
import { cabecalho, escapar as e, tabela, selo, enviar, mensagem, data, baixar } from './ui.js';
import { periodo, validarPeriodo } from './inspecoes.js';

const numero = new Intl.NumberFormat('pt-BR');
const colunas = [
  ['id', 'Inspeção'], ['lote', 'Lote'], ['produto_codigo', 'Código do produto'],
  ['produto', 'Produto'], ['checklist', 'Checklist'], ['inspetor', 'Inspetor'],
  ['status', 'Situação'], ['iniciada_em', 'Início'], ['finalizada_em', 'Conclusão'],
  ['respostas', 'Respostas'], ['nao_conformes', 'Respostas não conformes'],
  ['nao_conformidades', 'Não conformidades'],
];

function csvCelula(valor) {
  let texto = String(valor ?? '');
  if (/^[\s\u0000-\u001f]*[=+@-]|^[\r\n\t]/.test(texto)) texto = "'" + texto;
  return '"' + texto.replaceAll('"', '""') + '"';
}

function exportar(linhas) {
  const csv = [colunas.map(([, titulo]) => csvCelula(titulo)).join(';'),
    ...linhas.map((item) => colunas.map(([chave]) => csvCelula(item[chave])).join(';'))];
  baixar(new Blob(['\uFEFF', csv.join('\r\n')], { type: 'text/csv;charset=utf-8' }), 'relatorio-inspecoes.csv');
}

function painelMarkup(indicadores, series) {
  const { inspecoes, qualidade, nao_conformidades: ocorrencias } = indicadores;
  const cards = [
    ['Inspeções registradas', inspecoes.total, ''],
    ['Inspeções em andamento', inspecoes.em_andamento, ''],
    ['Taxa de conclusão', inspecoes.taxa_conclusao, '%'],
    ['Taxa de conformidade', qualidade.taxa_conformidade, '%'],
  ];
  const dias = series.por_dia.slice(-14);
  const maximo = Math.max(1, ...dias.map((item) => item.total));
  return `<div class="grade indicadores">${cards.map(([titulo, valor, unidade]) =>
    `<section class="card"><h2>${titulo}</h2><strong>${numero.format(valor)}${unidade}</strong></section>`).join('')}</div>
    <section class="card"><h2>Inspeções por dia</h2><p>Até 14 datas com registros no período filtrado.</p>
    ${dias.length ? `<ul class="grafico">${dias.map((item) => `<li><span>${e(item.data.split('-').reverse().join('/'))}</span>
      <meter min="0" max="${maximo}" value="${Number(item.total)}" aria-label="Inspeções em ${e(item.data)}"></meter>
      <span>${e(item.total)} no total · ${e(item.finalizadas)} finalizada(s)</span></li>`).join('')}</ul>` : '<p class="vazio">Não há inspeções no período.</p>'}</section>
    <section class="card"><h2>Resultados por produto</h2>${tabela(['Produto', 'Inspeções', 'Respostas', 'Respostas não conformes'],
      series.por_produto.map((item) => [e(item.produto), e(item.inspecoes), e(item.respostas), e(item.nao_conformes)]))}</section>
    <section class="card"><h2>Não conformidades por severidade</h2>${tabela(['Severidade', 'Situação', 'Total'],
      ocorrencias.map((item) => [selo(item.severidade), selo(item.status), e(item.total)]))}</section>`;
}

function tabelaRelatorio(registros) {
  return tabela(['Inspeção', 'Lote', 'Produto', 'Inspetor', 'Início', 'Situação', 'Respostas', 'Ocorrências'],
    registros.map((item) => [
      `<a href="#/inspecoes/${e(item.id)}">#${e(item.id)}</a>`, e(item.lote), e(item.produto), e(item.inspetor),
      e(data(item.iniciada_em)), selo(item.status), e(item.respostas), e(item.nao_conformidades),
    ]));
}

export function relatorio(painel) {
  return async (root, _id, signal) => {
    root.innerHTML = cabecalho(painel ? 'Painel de qualidade' : 'Relatório de inspeções',
      painel ? 'Acompanhe conclusão, conformidade e ocorrências por período.' : 'Consulte as inspeções do período e exporte os resultados.') + `
      <form class="card" data-periodo><div class="grade">${periodo()}</div>
      <div class="acoes"><button>Aplicar filtros</button>${painel ? '' : '<button class="secundario" type="button" data-csv disabled>Exportar CSV</button>'}</div>
      <p role="status"></p></form><div data-resultado></div>`;
    const form = root.querySelector('form');
    const destino = root.querySelector('[data-resultado]');
    const csv = root.querySelector('[data-csv]');
    let registros = [];
    async function carregar(valores) {
      validarPeriodo(valores);
      try {
        destino.innerHTML = '<p role="status">Carregando dados…</p>';
        if (csv) csv.disabled = true;
        if (painel) {
          const [indicadores, series] = await Promise.all([
            api(filtro('/relatorios/indicadores', valores), { signal }),
            api(filtro('/relatorios/dashboard', valores), { signal }),
          ]);
          destino.innerHTML = painelMarkup(indicadores, series);
        } else {
          registros = await api(filtro('/relatorios/inspecoes', valores), { signal });
          destino.innerHTML = `<section class="card"><h2>Registros</h2>${tabelaRelatorio(registros)}</section>`;
        }
      } catch (erro) {
        destino.replaceChildren();
        throw erro;
      }
    }
    function consultar() {
      return enviar(form, async (campos) => {
        await carregar(Object.fromEntries(campos));
        mensagem(form.querySelector('[role="status"]'), '');
      }).then(() => {
        if (csv) csv.disabled = !registros.length || !destino.querySelector('table');
      });
    }
    form.onsubmit = (evento) => {
      evento.preventDefault();
      consultar();
    };
    if (csv) csv.onclick = () => exportar(registros);
    await consultar();
  };
}
