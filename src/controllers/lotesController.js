const { executar } = require('../config/database');
const AppError = require('../utils/AppError');
const { textoObrigatorio, idValido } = require('../utils/validacao');

function quantidadeValida(valor) {
  const quantidade = Number(valor);
  if (!Number.isInteger(quantidade) || quantidade <= 0) throw new AppError('A quantidade deve ser um número inteiro positivo.');
  return quantidade;
}

function dataValida(valor) {
  if (valor === undefined || valor === null || valor === '') return null;
  if (!/^\d{4}-\d{2}-\d{2}$/.test(valor) || Number.isNaN(Date.parse(`${valor}T00:00:00Z`))) {
    throw new AppError('A data de fabricação deve estar no formato AAAA-MM-DD.');
  }
  return valor;
}

async function validarProduto(id) {
  const produto = await executar('SELECT 1 FROM produtos WHERE id = $1 AND ativo = TRUE', [id]);
  if (!produto.rowCount) throw new AppError('Produto não encontrado ou inativo.', 404);
}

async function listar(req, res) {
  const parametros = [];
  const filtros = [];
  if (req.query.produto_id) {
    parametros.push(idValido(req.query.produto_id, 'produto_id'));
    filtros.push(`l.produto_id = $${parametros.length}`);
  }
  if (req.query.status) {
    parametros.push(req.query.status);
    filtros.push(`l.status = $${parametros.length}`);
  }
  if (req.query.todos !== 'true' || req.usuario.perfil === 'INSPETOR') filtros.push('l.ativo = TRUE');
  const where = filtros.length ? `WHERE ${filtros.join(' AND ')}` : '';
  const resultado = await executar(
    `SELECT l.*, p.codigo AS produto_codigo, p.nome AS produto_nome
     FROM lotes l JOIN produtos p ON p.id = l.produto_id ${where}
     ORDER BY l.criado_em DESC`,
    parametros,
  );
  res.json(resultado.rows);
}

async function buscar(req, res) {
  const resultado = await executar(
    `SELECT l.*, p.codigo AS produto_codigo, p.nome AS produto_nome
     FROM lotes l JOIN produtos p ON p.id = l.produto_id WHERE l.id = $1`,
    [idValido(req.params.id)],
  );
  if (!resultado.rowCount) throw new AppError('Lote não encontrado.', 404);
  res.json(resultado.rows[0]);
}

async function criar(req, res) {
  const produtoId = idValido(req.body.produto_id, 'produto_id');
  await validarProduto(produtoId);
  const resultado = await executar(
    `INSERT INTO lotes (produto_id, codigo, quantidade, data_fabricacao)
     VALUES ($1, $2, $3, $4) RETURNING *`,
    [produtoId, textoObrigatorio(req.body.codigo, 'codigo', 50).toUpperCase(), quantidadeValida(req.body.quantidade), dataValida(req.body.data_fabricacao)],
  );
  res.status(201).json(resultado.rows[0]);
}

async function atualizar(req, res) {
  const id = idValido(req.params.id);
  const atual = await executar('SELECT * FROM lotes WHERE id = $1', [id]);
  if (!atual.rowCount) throw new AppError('Lote não encontrado.', 404);
  if (atual.rows[0].status !== 'PENDENTE') throw new AppError('Somente lotes pendentes podem ser alterados.', 409);
  const lote = atual.rows[0];
  const produtoId = req.body.produto_id === undefined ? lote.produto_id : idValido(req.body.produto_id, 'produto_id');
  await validarProduto(produtoId);
  const resultado = await executar(
    `UPDATE lotes SET produto_id = $1, codigo = $2, quantidade = $3, data_fabricacao = $4,
       atualizado_em = CURRENT_TIMESTAMP WHERE id = $5 RETURNING *`,
    [
      produtoId,
      req.body.codigo === undefined ? lote.codigo : textoObrigatorio(req.body.codigo, 'codigo', 50).toUpperCase(),
      req.body.quantidade === undefined ? lote.quantidade : quantidadeValida(req.body.quantidade),
      req.body.data_fabricacao === undefined ? lote.data_fabricacao : dataValida(req.body.data_fabricacao),
      id,
    ],
  );
  res.json(resultado.rows[0]);
}

async function desativar(req, res) {
  const id = idValido(req.params.id);
  const resultado = await executar(
    `UPDATE lotes SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP
     WHERE id = $1 AND ativo = TRUE AND status = 'PENDENTE' RETURNING id`,
    [id],
  );
  if (!resultado.rowCount) throw new AppError('Lote não encontrado, já inativo ou possui inspeção.', 409);
  res.status(204).send();
}

module.exports = { listar, buscar, criar, atualizar, desativar };
