const { executar } = require('../config/database');
const AppError = require('../utils/AppError');
const { idValido, textoObrigatorio, valorPermitido } = require('../utils/validacao');

const SEVERIDADES = ['BAIXA', 'MEDIA', 'ALTA', 'CRITICA'];
const STATUS = ['ABERTA', 'EM_ANALISE', 'RESOLVIDA'];

async function obterInspecao(id, usuario) {
  const resultado = await executar('SELECT id, inspetor_id FROM inspecoes WHERE id = $1', [id]);
  if (!resultado.rowCount) throw new AppError('Inspeção não encontrada.', 404);
  if (usuario.perfil === 'INSPETOR' && Number(resultado.rows[0].inspetor_id) !== Number(usuario.id)) {
    throw new AppError('Você não tem permissão para acessar esta inspeção.', 403);
  }
  return resultado.rows[0];
}

async function listar(req, res) {
  const parametros = [];
  const filtros = [];
  if (req.usuario.perfil === 'INSPETOR') {
    parametros.push(req.usuario.id);
    filtros.push(`i.inspetor_id = $${parametros.length}`);
  }
  if (req.query.inspecao_id) {
    parametros.push(idValido(req.query.inspecao_id, 'inspecao_id'));
    filtros.push(`nc.inspecao_id = $${parametros.length}`);
  }
  if (req.query.status) {
    parametros.push(valorPermitido(req.query.status, STATUS, 'status'));
    filtros.push(`nc.status = $${parametros.length}`);
  }
  const where = filtros.length ? `WHERE ${filtros.join(' AND ')}` : '';
  const resultado = await executar(
    `SELECT nc.*, u.nome AS criado_por_nome, COUNT(e.id)::int AS total_evidencias
     FROM nao_conformidades nc JOIN inspecoes i ON i.id = nc.inspecao_id
     JOIN usuarios u ON u.id = nc.criado_por LEFT JOIN evidencias e ON e.nao_conformidade_id = nc.id
     ${where} GROUP BY nc.id, u.nome ORDER BY nc.criado_em DESC`, parametros,
  );
  res.json(resultado.rows);
}

async function buscar(req, res) {
  const id = idValido(req.params.id);
  const resultado = await executar('SELECT * FROM nao_conformidades WHERE id = $1', [id]);
  if (!resultado.rowCount) throw new AppError('Não conformidade não encontrada.', 404);
  await obterInspecao(resultado.rows[0].inspecao_id, req.usuario);
  const evidencias = await executar(
    `SELECT id, nome_original, mime_type, tamanho, enviado_por, criado_em
     FROM evidencias WHERE nao_conformidade_id = $1 ORDER BY criado_em`, [id],
  );
  res.json({ ...resultado.rows[0], evidencias: evidencias.rows });
}

async function criar(req, res) {
  const inspecaoId = idValido(req.body.inspecao_id, 'inspecao_id');
  await obterInspecao(inspecaoId, req.usuario);
  const respostaId = req.body.resposta_id ? idValido(req.body.resposta_id, 'resposta_id') : null;
  if (respostaId) {
    const resposta = await executar(
      'SELECT 1 FROM respostas_inspecao WHERE id = $1 AND inspecao_id = $2', [respostaId, inspecaoId],
    );
    if (!resposta.rowCount) throw new AppError('A resposta não pertence à inspeção informada.', 409);
  }
  const resultado = await executar(
    `INSERT INTO nao_conformidades (inspecao_id, resposta_id, descricao, severidade, criado_por)
     VALUES ($1, $2, $3, $4, $5) RETURNING *`,
    [
      inspecaoId, respostaId, textoObrigatorio(req.body.descricao, 'descricao', 2000),
      valorPermitido(req.body.severidade, SEVERIDADES, 'severidade'), req.usuario.id,
    ],
  );
  res.status(201).json(resultado.rows[0]);
}

async function atualizarStatus(req, res) {
  const id = idValido(req.params.id);
  const status = valorPermitido(req.body.status, STATUS, 'status');
  const resultado = await executar(
    `UPDATE nao_conformidades SET status = $1, atualizado_em = CURRENT_TIMESTAMP WHERE id = $2 RETURNING *`, [status, id],
  );
  if (!resultado.rowCount) throw new AppError('Não conformidade não encontrada.', 404);
  res.json(resultado.rows[0]);
}

module.exports = { listar, buscar, criar, atualizarStatus, obterInspecao };
