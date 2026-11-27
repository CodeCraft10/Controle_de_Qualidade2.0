const { executar } = require('../config/database');
const AppError = require('../utils/AppError');
const { textoObrigatorio, textoOpcional, idValido, valorPermitido } = require('../utils/validacao');

const TIPOS = ['BOOLEANO', 'NUMERICO', 'TEXTO'];

function limites(tipo, minimo, maximo) {
  if (tipo !== 'NUMERICO') return [null, null];
  const min = minimo === undefined || minimo === null || minimo === '' ? null : Number(minimo);
  const max = maximo === undefined || maximo === null || maximo === '' ? null : Number(maximo);
  if ((min !== null && !Number.isFinite(min)) || (max !== null && !Number.isFinite(max))) {
    throw new AppError('Os limites do critério devem ser números.');
  }
  if (min !== null && max !== null && min > max) throw new AppError('O valor mínimo não pode ser maior que o máximo.');
  return [min, max];
}

async function listar(req, res) {
  const todos = req.query.todos === 'true' && req.usuario.perfil !== 'INSPETOR';
  const resultado = await executar(`SELECT * FROM criterios ${todos ? '' : 'WHERE ativo = TRUE'} ORDER BY nome`);
  res.json(resultado.rows);
}

async function buscar(req, res) {
  const resultado = await executar('SELECT * FROM criterios WHERE id = $1', [idValido(req.params.id)]);
  if (!resultado.rowCount) throw new AppError('Critério não encontrado.', 404);
  res.json(resultado.rows[0]);
}

async function criar(req, res) {
  const tipo = valorPermitido(req.body.tipo, TIPOS, 'tipo');
  const [minimo, maximo] = limites(tipo, req.body.valor_minimo, req.body.valor_maximo);
  const resultado = await executar(
    `INSERT INTO criterios (nome, descricao, tipo, valor_minimo, valor_maximo)
     VALUES ($1, $2, $3, $4, $5) RETURNING *`,
    [textoObrigatorio(req.body.nome, 'nome', 120), textoOpcional(req.body.descricao, 'descricao'), tipo, minimo, maximo],
  );
  res.status(201).json(resultado.rows[0]);
}

async function atualizar(req, res) {
  const id = idValido(req.params.id);
  const usado = await executar(
    `SELECT 1 FROM checklist_itens ci JOIN respostas_inspecao r ON r.checklist_item_id = ci.id
     JOIN inspecoes i ON i.id = r.inspecao_id WHERE ci.criterio_id = $1 AND i.status = 'FINALIZADA' LIMIT 1`,
    [id],
  );
  if (usado.rowCount) throw new AppError('Um critério usado em inspeção finalizada não pode ser alterado.', 409);
  const atual = await executar('SELECT * FROM criterios WHERE id = $1', [id]);
  if (!atual.rowCount) throw new AppError('Critério não encontrado.', 404);
  const criterio = atual.rows[0];
  const tipo = req.body.tipo === undefined ? criterio.tipo : valorPermitido(req.body.tipo, TIPOS, 'tipo');
  const [minimo, maximo] = limites(tipo,
    req.body.valor_minimo === undefined ? criterio.valor_minimo : req.body.valor_minimo,
    req.body.valor_maximo === undefined ? criterio.valor_maximo : req.body.valor_maximo);
  const resultado = await executar(
    `UPDATE criterios SET nome = $1, descricao = $2, tipo = $3, valor_minimo = $4,
       valor_maximo = $5, atualizado_em = CURRENT_TIMESTAMP WHERE id = $6 RETURNING *`,
    [
      req.body.nome === undefined ? criterio.nome : textoObrigatorio(req.body.nome, 'nome', 120),
      req.body.descricao === undefined ? criterio.descricao : textoOpcional(req.body.descricao, 'descricao'),
      tipo, minimo, maximo, id,
    ],
  );
  res.json(resultado.rows[0]);
}

async function desativar(req, res) {
  const id = idValido(req.params.id);
  const emUso = await executar(
    `SELECT 1 FROM checklist_itens ci JOIN checklists c ON c.id = ci.checklist_id
     WHERE ci.criterio_id = $1 AND c.ativo = TRUE LIMIT 1`, [id],
  );
  if (emUso.rowCount) throw new AppError('Remova o critério dos checklists ativos antes de desativá-lo.', 409);
  const resultado = await executar(
    'UPDATE criterios SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP WHERE id = $1 AND ativo = TRUE RETURNING id', [id],
  );
  if (!resultado.rowCount) throw new AppError('Critério não encontrado ou já inativo.', 404);
  res.status(204).send();
}

module.exports = { listar, buscar, criar, atualizar, desativar };
