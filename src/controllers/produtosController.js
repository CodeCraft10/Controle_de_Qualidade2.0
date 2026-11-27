const { executar } = require('../config/database');
const AppError = require('../utils/AppError');
const { textoObrigatorio, textoOpcional, idValido } = require('../utils/validacao');

async function listar(req, res) {
  const somenteAtivos = req.query.todos !== 'true' || req.usuario.perfil === 'INSPETOR';
  const resultado = await executar(
    `SELECT id, codigo, nome, descricao, ativo, criado_em, atualizado_em
     FROM produtos ${somenteAtivos ? 'WHERE ativo = TRUE' : ''} ORDER BY nome`,
  );
  res.json(resultado.rows);
}

async function buscar(req, res) {
  const resultado = await executar('SELECT * FROM produtos WHERE id = $1', [idValido(req.params.id)]);
  if (!resultado.rowCount) throw new AppError('Produto não encontrado.', 404);
  res.json(resultado.rows[0]);
}

async function criar(req, res) {
  const dados = [
    textoObrigatorio(req.body.codigo, 'codigo', 50).toUpperCase(),
    textoObrigatorio(req.body.nome, 'nome', 120),
    textoOpcional(req.body.descricao, 'descricao'),
  ];
  const resultado = await executar(
    `INSERT INTO produtos (codigo, nome, descricao) VALUES ($1, $2, $3) RETURNING *`,
    dados,
  );
  res.status(201).json(resultado.rows[0]);
}

async function atualizar(req, res) {
  const id = idValido(req.params.id);
  const atual = await executar('SELECT * FROM produtos WHERE id = $1', [id]);
  if (!atual.rowCount) throw new AppError('Produto não encontrado.', 404);
  const produto = atual.rows[0];
  const codigo = req.body.codigo === undefined ? produto.codigo : textoObrigatorio(req.body.codigo, 'codigo', 50).toUpperCase();
  const nome = req.body.nome === undefined ? produto.nome : textoObrigatorio(req.body.nome, 'nome', 120);
  const descricao = req.body.descricao === undefined ? produto.descricao : textoOpcional(req.body.descricao, 'descricao');
  const resultado = await executar(
    `UPDATE produtos SET codigo = $1, nome = $2, descricao = $3, atualizado_em = CURRENT_TIMESTAMP
     WHERE id = $4 RETURNING *`,
    [codigo, nome, descricao, id],
  );
  res.json(resultado.rows[0]);
}

async function desativar(req, res) {
  const id = idValido(req.params.id);
  const emUso = await executar(
    `SELECT 1 FROM lotes l JOIN inspecoes i ON i.lote_id = l.id
     WHERE l.produto_id = $1 AND i.status = 'EM_ANDAMENTO' LIMIT 1`,
    [id],
  );
  if (emUso.rowCount) throw new AppError('O produto possui uma inspeção em andamento e não pode ser desativado.', 409);
  const resultado = await executar(
    'UPDATE produtos SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP WHERE id = $1 AND ativo = TRUE RETURNING id',
    [id],
  );
  if (!resultado.rowCount) throw new AppError('Produto não encontrado ou já inativo.', 404);
  res.status(204).send();
}

module.exports = { listar, buscar, criar, atualizar, desativar };
