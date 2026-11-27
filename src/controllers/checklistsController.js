const { executar, transacao } = require('../config/database');
const AppError = require('../utils/AppError');
const { textoObrigatorio, textoOpcional, idValido, booleanoValido } = require('../utils/validacao');

function validarItens(itens) {
  if (!Array.isArray(itens) || !itens.length) throw new AppError('O checklist deve possuir ao menos um critério.');
  const ids = itens.map((item) => idValido(item.criterio_id, 'criterio_id'));
  if (new Set(ids).size !== ids.length) throw new AppError('Um critério não pode ser repetido no checklist.');
  return itens.map((item, indice) => ({
    criterioId: ids[indice],
    obrigatorio: item.obrigatorio === undefined ? true : booleanoValido(item.obrigatorio, 'obrigatorio'),
    ordem: indice + 1,
  }));
}

async function conferirCriterios(itens, cliente) {
  const marcadores = itens.map((_, indice) => `$${indice + 1}`).join(', ');
  const resultado = await executar(
    `SELECT id FROM criterios WHERE ativo = TRUE AND id IN (${marcadores})`,
    itens.map((item) => item.criterioId), cliente,
  );
  if (resultado.rowCount !== itens.length) throw new AppError('Um ou mais critérios não existem ou estão inativos.', 404);
}

async function carregar(id) {
  const checklist = await executar('SELECT * FROM checklists WHERE id = $1', [id]);
  if (!checklist.rowCount) throw new AppError('Checklist não encontrado.', 404);
  const itens = await executar(
    `SELECT ci.id, ci.criterio_id, ci.obrigatorio, ci.ordem, c.nome, c.descricao,
            c.tipo, c.valor_minimo, c.valor_maximo
     FROM checklist_itens ci JOIN criterios c ON c.id = ci.criterio_id
     WHERE ci.checklist_id = $1 ORDER BY ci.ordem`, [id],
  );
  return { ...checklist.rows[0], itens: itens.rows };
}

async function listar(req, res) {
  const todos = req.query.todos === 'true' && req.usuario.perfil !== 'INSPETOR';
  const resultado = await executar(`SELECT * FROM checklists ${todos ? '' : 'WHERE ativo = TRUE'} ORDER BY nome`);
  res.json(resultado.rows);
}

async function buscar(req, res) {
  res.json(await carregar(idValido(req.params.id)));
}

async function criar(req, res) {
  const nome = textoObrigatorio(req.body.nome, 'nome', 120);
  const descricao = textoOpcional(req.body.descricao, 'descricao');
  const itens = validarItens(req.body.itens);
  const id = await transacao(async (cliente) => {
    await conferirCriterios(itens, cliente);
    const checklist = await executar(
      'INSERT INTO checklists (nome, descricao) VALUES ($1, $2) RETURNING id', [nome, descricao], cliente,
    );
    for (const item of itens) {
      await executar(
        `INSERT INTO checklist_itens (checklist_id, criterio_id, obrigatorio, ordem)
         VALUES ($1, $2, $3, $4)`,
        [checklist.rows[0].id, item.criterioId, item.obrigatorio, item.ordem], cliente,
      );
    }
    return checklist.rows[0].id;
  });
  res.status(201).json(await carregar(id));
}

async function atualizar(req, res) {
  const id = idValido(req.params.id);
  const atual = await executar('SELECT * FROM checklists WHERE id = $1', [id]);
  if (!atual.rowCount) throw new AppError('Checklist não encontrado.', 404);
  const resultado = await executar(
    `UPDATE checklists SET nome = $1, descricao = $2, atualizado_em = CURRENT_TIMESTAMP
     WHERE id = $3 RETURNING *`,
    [
      req.body.nome === undefined ? atual.rows[0].nome : textoObrigatorio(req.body.nome, 'nome', 120),
      req.body.descricao === undefined ? atual.rows[0].descricao : textoOpcional(req.body.descricao, 'descricao'),
      id,
    ],
  );
  res.json(resultado.rows[0]);
}

async function substituirItens(req, res) {
  const id = idValido(req.params.id);
  const itens = validarItens(req.body.itens);
  await transacao(async (cliente) => {
    const checklist = await executar('SELECT id FROM checklists WHERE id = $1 AND ativo = TRUE', [id], cliente);
    if (!checklist.rowCount) throw new AppError('Checklist não encontrado ou inativo.', 404);
    const usado = await executar('SELECT 1 FROM inspecoes WHERE checklist_id = $1 LIMIT 1', [id], cliente);
    if (usado.rowCount) throw new AppError('Os itens de um checklist já usado em inspeção não podem ser alterados.', 409);
    await conferirCriterios(itens, cliente);
    await executar('DELETE FROM checklist_itens WHERE checklist_id = $1', [id], cliente);
    for (const item of itens) {
      await executar(
        `INSERT INTO checklist_itens (checklist_id, criterio_id, obrigatorio, ordem)
         VALUES ($1, $2, $3, $4)`, [id, item.criterioId, item.obrigatorio, item.ordem], cliente,
      );
    }
  });
  res.json(await carregar(id));
}

async function desativar(req, res) {
  const id = idValido(req.params.id);
  const emUso = await executar(
    `SELECT 1 FROM inspecoes WHERE checklist_id = $1 AND status = 'EM_ANDAMENTO' LIMIT 1`, [id],
  );
  if (emUso.rowCount) throw new AppError('O checklist possui inspeção em andamento e não pode ser desativado.', 409);
  const resultado = await executar(
    'UPDATE checklists SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP WHERE id = $1 AND ativo = TRUE RETURNING id', [id],
  );
  if (!resultado.rowCount) throw new AppError('Checklist não encontrado ou já inativo.', 404);
  res.status(204).send();
}

module.exports = { listar, buscar, criar, atualizar, substituirItens, desativar };
