const { executar } = require('../config/database');
const AppError = require('../utils/AppError');

function filtrosPeriodo(query, alias = 'i') {
  const parametros = [];
  const filtros = [];
  if (query.de) {
    parametros.push(query.de);
    filtros.push(`${alias}.iniciada_em >= $${parametros.length}::date`);
  }
  if (query.ate) {
    parametros.push(query.ate);
    filtros.push(`${alias}.iniciada_em < ($${parametros.length}::date + INTERVAL '1 day')`);
  }
  return { parametros, where: filtros.length ? `WHERE ${filtros.join(' AND ')}` : '' };
}

function percentual(parte, total) {
  return total ? Number(((Number(parte) / Number(total)) * 100).toFixed(2)) : 0;
}

async function indicadores(req, res) {
  const { parametros, where } = filtrosPeriodo(req.query);
  const inspecoes = await executar(
    `SELECT COUNT(*)::int AS total,
            COUNT(*) FILTER (WHERE i.status = 'FINALIZADA')::int AS finalizadas,
            COUNT(*) FILTER (WHERE i.status = 'EM_ANDAMENTO')::int AS em_andamento
     FROM inspecoes i ${where}`, parametros,
  );
  const respostas = await executar(
    `SELECT COUNT(r.id)::int AS total,
            COUNT(r.id) FILTER (WHERE r.conforme = TRUE)::int AS conformes
     FROM respostas_inspecao r JOIN inspecoes i ON i.id = r.inspecao_id ${where}`, parametros,
  );
  const naoConformidades = await executar(
    `SELECT nc.severidade, nc.status, COUNT(*)::int AS total
     FROM nao_conformidades nc JOIN inspecoes i ON i.id = nc.inspecao_id
     ${where} GROUP BY nc.severidade, nc.status ORDER BY nc.severidade, nc.status`, parametros,
  );
  const dadosInspecoes = inspecoes.rows[0];
  const dadosRespostas = respostas.rows[0];
  res.json({
    inspecoes: {
      ...dadosInspecoes,
      taxa_conclusao: percentual(dadosInspecoes.finalizadas, dadosInspecoes.total),
    },
    qualidade: {
      respostas: dadosRespostas.total,
      respostas_conformes: dadosRespostas.conformes,
      taxa_conformidade: percentual(dadosRespostas.conformes, dadosRespostas.total),
    },
    nao_conformidades: naoConformidades.rows,
    observacao: 'Aprovação e reprovação de lotes dependem da regra ainda não definida pela equipe.',
  });
}

async function dadosDashboard(req, res) {
  const { parametros, where } = filtrosPeriodo(req.query);
  const resultado = await executar(
    `SELECT i.iniciada_em, i.status, p.nome AS produto_nome,
            COUNT(r.id)::int AS respostas,
            COUNT(r.id) FILTER (WHERE r.conforme = FALSE)::int AS nao_conformes
     FROM inspecoes i JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
     LEFT JOIN respostas_inspecao r ON r.inspecao_id = i.id
     ${where} GROUP BY i.id, p.nome ORDER BY i.iniciada_em`, parametros,
  );
  const porDia = {};
  const porProduto = {};
  for (const item of resultado.rows) {
    const dia = new Date(item.iniciada_em).toISOString().slice(0, 10);
    porDia[dia] ||= { data: dia, total: 0, finalizadas: 0 };
    porDia[dia].total += 1;
    if (item.status === 'FINALIZADA') porDia[dia].finalizadas += 1;
    porProduto[item.produto_nome] ||= { produto: item.produto_nome, inspecoes: 0, respostas: 0, nao_conformes: 0 };
    porProduto[item.produto_nome].inspecoes += 1;
    porProduto[item.produto_nome].respostas += Number(item.respostas);
    porProduto[item.produto_nome].nao_conformes += Number(item.nao_conformes);
  }
  res.json({ por_dia: Object.values(porDia), por_produto: Object.values(porProduto) });
}

function csvCampo(valor) {
  const texto = valor === null || valor === undefined ? '' : String(valor);
  return `"${texto.replaceAll('"', '""')}"`;
}

async function relatorioInspecoes(req, res) {
  const { parametros, where } = filtrosPeriodo(req.query);
  const resultado = await executar(
    `SELECT i.id, i.status, i.iniciada_em, i.finalizada_em, l.codigo AS lote,
            p.codigo AS produto_codigo, p.nome AS produto, c.nome AS checklist,
            u.nome AS inspetor,
            COUNT(DISTINCT r.id)::int AS respostas,
            COUNT(DISTINCT r.id) FILTER (WHERE r.conforme = FALSE)::int AS nao_conformes,
            COUNT(DISTINCT nc.id)::int AS nao_conformidades
     FROM inspecoes i JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
     JOIN checklists c ON c.id = i.checklist_id JOIN usuarios u ON u.id = i.inspetor_id
     LEFT JOIN respostas_inspecao r ON r.inspecao_id = i.id
     LEFT JOIN nao_conformidades nc ON nc.inspecao_id = i.id
     ${where} GROUP BY i.id, l.codigo, p.codigo, p.nome, c.nome, u.nome ORDER BY i.iniciada_em DESC`, parametros,
  );
  if (req.query.formato !== 'csv') return res.json(resultado.rows);
  if (!resultado.rows.length) throw new AppError('Não há dados para exportar no período informado.', 404);
  const colunas = Object.keys(resultado.rows[0]);
  const linhas = [colunas.join(','), ...resultado.rows.map((item) => colunas.map((coluna) => csvCampo(item[coluna])).join(','))];
  res.attachment(`relatorio-inspecoes-${new Date().toISOString().slice(0, 10)}.csv`);
  return res.type('text/csv').send(`\uFEFF${linhas.join('\n')}`);
}

module.exports = { indicadores, dadosDashboard, relatorioInspecoes };
