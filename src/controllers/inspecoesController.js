const { executar, transacao } = require('../config/database');
const AppError = require('../utils/AppError');
const { idValido, textoOpcional, valorPermitido } = require('../utils/validacao');

function podeAcessar(inspecao, usuario) {
  return usuario.perfil !== 'INSPETOR' || Number(inspecao.inspetor_id) === Number(usuario.id);
}

function validarAcesso(inspecao, usuario) {
  if (!podeAcessar(inspecao, usuario)) throw new AppError('Você não tem permissão para acessar esta inspeção.', 403);
}

async function listar(req, res) {
  const pagina = Math.max(Number.parseInt(req.query.pagina, 10) || 1, 1);
  const limite = Math.min(Math.max(Number.parseInt(req.query.limite, 10) || 20, 1), 100);
  const parametros = [];
  const filtros = [];
  if (req.usuario.perfil === 'INSPETOR') {
    parametros.push(req.usuario.id);
    filtros.push(`i.inspetor_id = $${parametros.length}`);
  } else if (req.query.inspetor_id) {
    parametros.push(idValido(req.query.inspetor_id, 'inspetor_id'));
    filtros.push(`i.inspetor_id = $${parametros.length}`);
  }
  if (req.query.lote_id) {
    parametros.push(idValido(req.query.lote_id, 'lote_id'));
    filtros.push(`i.lote_id = $${parametros.length}`);
  }
  if (req.query.status) {
    parametros.push(valorPermitido(req.query.status, ['EM_ANDAMENTO', 'FINALIZADA'], 'status'));
    filtros.push(`i.status = $${parametros.length}`);
  }
  if (req.query.de) {
    parametros.push(req.query.de);
    filtros.push(`i.iniciada_em >= $${parametros.length}`);
  }
  if (req.query.ate) {
    parametros.push(req.query.ate);
    filtros.push(`i.iniciada_em < ($${parametros.length}::date + INTERVAL '1 day')`);
  }
  const where = filtros.length ? `WHERE ${filtros.join(' AND ')}` : '';
  const contagem = await executar(`SELECT COUNT(*)::int AS total FROM inspecoes i ${where}`, parametros);
  parametros.push(limite, (pagina - 1) * limite);
  const resultado = await executar(
    `SELECT i.*, l.codigo AS lote_codigo, p.nome AS produto_nome, c.nome AS checklist_nome,
            u.nome AS inspetor_nome
     FROM inspecoes i
     JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
     JOIN checklists c ON c.id = i.checklist_id JOIN usuarios u ON u.id = i.inspetor_id
     ${where} ORDER BY i.iniciada_em DESC LIMIT $${parametros.length - 1} OFFSET $${parametros.length}`,
    parametros,
  );
  res.json({ dados: resultado.rows, pagina, limite, total: contagem.rows[0].total });
}

async function carregar(id) {
  const resultado = await executar(
    `SELECT i.*, l.codigo AS lote_codigo, p.id AS produto_id, p.nome AS produto_nome,
            c.nome AS checklist_nome, u.nome AS inspetor_nome
     FROM inspecoes i JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
     JOIN checklists c ON c.id = i.checklist_id JOIN usuarios u ON u.id = i.inspetor_id
     WHERE i.id = $1`, [id],
  );
  if (!resultado.rowCount) throw new AppError('Inspeção não encontrada.', 404);
  const respostas = await executar(
    `SELECT r.*, ci.ordem, ci.obrigatorio, c.nome AS criterio_nome, c.tipo,
            c.valor_minimo, c.valor_maximo
     FROM checklist_itens ci JOIN criterios c ON c.id = ci.criterio_id
     LEFT JOIN respostas_inspecao r ON r.checklist_item_id = ci.id AND r.inspecao_id = $1
     WHERE ci.checklist_id = $2 ORDER BY ci.ordem`,
    [id, resultado.rows[0].checklist_id],
  );
  return { ...resultado.rows[0], respostas: respostas.rows };
}

async function buscar(req, res) {
  const inspecao = await carregar(idValido(req.params.id));
  validarAcesso(inspecao, req.usuario);
  res.json(inspecao);
}

async function iniciar(req, res) {
  const loteId = idValido(req.body.lote_id, 'lote_id');
  const checklistId = idValido(req.body.checklist_id, 'checklist_id');
  const inspetorId = req.usuario.perfil === 'INSPETOR'
    ? Number(req.usuario.id) : idValido(req.body.inspetor_id, 'inspetor_id');
  const observacao = textoOpcional(req.body.observacao, 'observacao');

  const id = await transacao(async (cliente) => {
    const lote = await executar('SELECT * FROM lotes WHERE id = $1 AND ativo = TRUE FOR UPDATE', [loteId], cliente);
    if (!lote.rowCount) throw new AppError('Lote não encontrado ou inativo.', 404);
    if (!['PENDENTE', 'INSPECIONADO'].includes(lote.rows[0].status)) {
      throw new AppError('O lote já possui uma inspeção em andamento.', 409);
    }
    const checklist = await executar(
      `SELECT c.id, COUNT(ci.id)::int AS itens FROM checklists c
       LEFT JOIN checklist_itens ci ON ci.checklist_id = c.id
       WHERE c.id = $1 AND c.ativo = TRUE GROUP BY c.id`, [checklistId], cliente,
    );
    if (!checklist.rowCount || !checklist.rows[0].itens) throw new AppError('Checklist não encontrado, inativo ou sem itens.', 404);
    const inspetor = await executar(
      `SELECT id FROM usuarios WHERE id = $1 AND perfil = 'INSPETOR' AND ativo = TRUE`, [inspetorId], cliente,
    );
    if (!inspetor.rowCount) throw new AppError('Inspetor não encontrado ou inativo.', 404);
    const aberta = await executar(
      `SELECT 1 FROM inspecoes WHERE lote_id = $1 AND status = 'EM_ANDAMENTO' LIMIT 1`, [loteId], cliente,
    );
    if (aberta.rowCount) throw new AppError('O lote já possui uma inspeção em andamento.', 409);
    const criada = await executar(
      `INSERT INTO inspecoes (lote_id, checklist_id, inspetor_id, observacao)
       VALUES ($1, $2, $3, $4) RETURNING id`, [loteId, checklistId, inspetorId, observacao], cliente,
    );
    await executar(
      `UPDATE lotes SET status = 'EM_INSPECAO', atualizado_em = CURRENT_TIMESTAMP WHERE id = $1`, [loteId], cliente,
    );
    return criada.rows[0].id;
  });
  res.status(201).json(await carregar(id));
}

function validarResposta(item, body) {
  let valorBooleano = null;
  let valorNumerico = null;
  let valorTexto = null;
  let conforme = body.conforme;
  if (item.tipo === 'BOOLEANO') {
    if (typeof body.valor !== 'boolean') throw new AppError('O valor do critério deve ser verdadeiro ou falso.');
    valorBooleano = body.valor;
  } else if (item.tipo === 'NUMERICO') {
    valorNumerico = Number(body.valor);
    if (!Number.isFinite(valorNumerico)) throw new AppError('O valor do critério deve ser numérico.');
    if (item.valor_minimo !== null || item.valor_maximo !== null) {
      conforme = (item.valor_minimo === null || valorNumerico >= Number(item.valor_minimo))
        && (item.valor_maximo === null || valorNumerico <= Number(item.valor_maximo));
    }
  } else {
    valorTexto = textoOpcional(body.valor, 'valor', 2000);
    if (!valorTexto) throw new AppError('O valor do critério é obrigatório.');
  }
  if (typeof conforme !== 'boolean') throw new AppError('Informe se a resposta está conforme.');
  return { valorBooleano, valorNumerico, valorTexto, conforme };
}

async function responder(req, res) {
  const inspecaoId = idValido(req.params.id);
  const itemId = idValido(req.params.itemId, 'item_id');
  const inspecao = await executar('SELECT * FROM inspecoes WHERE id = $1', [inspecaoId]);
  if (!inspecao.rowCount) throw new AppError('Inspeção não encontrada.', 404);
  validarAcesso(inspecao.rows[0], req.usuario);
  if (inspecao.rows[0].status !== 'EM_ANDAMENTO') throw new AppError('Uma inspeção finalizada não pode ser alterada.', 409);
  const item = await executar(
    `SELECT ci.id, c.tipo, c.valor_minimo, c.valor_maximo FROM checklist_itens ci
     JOIN criterios c ON c.id = ci.criterio_id WHERE ci.id = $1 AND ci.checklist_id = $2`,
    [itemId, inspecao.rows[0].checklist_id],
  );
  if (!item.rowCount) throw new AppError('Item não pertence ao checklist da inspeção.', 404);
  const valor = validarResposta(item.rows[0], req.body);
  const observacao = textoOpcional(req.body.observacao, 'observacao');
  const resultado = await executar(
    `INSERT INTO respostas_inspecao
       (inspecao_id, checklist_item_id, valor_booleano, valor_numerico, valor_texto, conforme, observacao)
     VALUES ($1, $2, $3, $4, $5, $6, $7)
     ON CONFLICT (inspecao_id, checklist_item_id) DO UPDATE SET
       valor_booleano = EXCLUDED.valor_booleano, valor_numerico = EXCLUDED.valor_numerico,
       valor_texto = EXCLUDED.valor_texto, conforme = EXCLUDED.conforme,
       observacao = EXCLUDED.observacao, respondida_em = CURRENT_TIMESTAMP RETURNING *`,
    [inspecaoId, itemId, valor.valorBooleano, valor.valorNumerico, valor.valorTexto, valor.conforme, observacao],
  );
  res.json(resultado.rows[0]);
}

async function finalizar(req, res) {
  const id = idValido(req.params.id);
  await transacao(async (cliente) => {
    const resultado = await executar('SELECT * FROM inspecoes WHERE id = $1 FOR UPDATE', [id], cliente);
    if (!resultado.rowCount) throw new AppError('Inspeção não encontrada.', 404);
    const inspecao = resultado.rows[0];
    validarAcesso(inspecao, req.usuario);
    if (inspecao.status === 'FINALIZADA') throw new AppError('A inspeção já foi finalizada.', 409);
    const pendentes = await executar(
      `SELECT COUNT(*)::int AS total FROM checklist_itens ci
       LEFT JOIN respostas_inspecao r ON r.checklist_item_id = ci.id AND r.inspecao_id = $1
       WHERE ci.checklist_id = $2 AND ci.obrigatorio = TRUE AND r.id IS NULL`,
      [id, inspecao.checklist_id], cliente,
    );
    if (pendentes.rows[0].total > 0) {
      throw new AppError(`A inspeção possui ${pendentes.rows[0].total} item(ns) obrigatório(s) sem resposta.`, 409);
    }
    await executar(
      `UPDATE inspecoes SET status = 'FINALIZADA', finalizada_em = CURRENT_TIMESTAMP WHERE id = $1`, [id], cliente,
    );
    await executar(
      `UPDATE lotes SET status = 'INSPECIONADO', atualizado_em = CURRENT_TIMESTAMP WHERE id = $1`, [inspecao.lote_id], cliente,
    );
  });
  res.json(await carregar(id));
}

module.exports = { listar, buscar, iniciar, responder, finalizar };
