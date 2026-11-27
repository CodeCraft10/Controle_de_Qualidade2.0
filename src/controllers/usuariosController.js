const bcrypt = require('bcryptjs');
const { executar } = require('../config/database');
const AppError = require('../utils/AppError');
const {
  textoObrigatorio, idValido, valorPermitido, emailValido, senhaValida, booleanoValido,
} = require('../utils/validacao');

const PERFIS = ['ADMIN', 'GESTOR', 'INSPETOR'];
const CAMPOS_PUBLICOS = 'id, nome, email, perfil, ativo, criado_em, atualizado_em';

async function listar(req, res) {
  const parametros = [];
  let filtro = '';
  if (req.query.perfil) {
    parametros.push(valorPermitido(req.query.perfil, PERFIS, 'perfil'));
    filtro = ` WHERE perfil = $${parametros.length}`;
  }
  const resultado = await executar(`SELECT ${CAMPOS_PUBLICOS} FROM usuarios${filtro} ORDER BY nome`, parametros);
  res.json(resultado.rows);
}

async function buscar(req, res) {
  const resultado = await executar(`SELECT ${CAMPOS_PUBLICOS} FROM usuarios WHERE id = $1`, [idValido(req.params.id)]);
  if (!resultado.rowCount) throw new AppError('Usuário não encontrado.', 404);
  res.json(resultado.rows[0]);
}

async function criar(req, res) {
  const nome = textoObrigatorio(req.body.nome, 'nome', 120);
  const email = emailValido(req.body.email);
  const senha = senhaValida(req.body.senha);
  const perfil = valorPermitido(req.body.perfil, PERFIS, 'perfil');
  const senhaHash = await bcrypt.hash(senha, 12);

  const resultado = await executar(
    `INSERT INTO usuarios (nome, email, senha_hash, perfil)
     VALUES ($1, $2, $3, $4) RETURNING ${CAMPOS_PUBLICOS}`,
    [nome, email, senhaHash, perfil],
  );
  res.status(201).json(resultado.rows[0]);
}

async function atualizar(req, res) {
  const id = idValido(req.params.id);
  const atual = await executar('SELECT * FROM usuarios WHERE id = $1', [id]);
  if (!atual.rowCount) throw new AppError('Usuário não encontrado.', 404);

  const nome = req.body.nome === undefined ? atual.rows[0].nome : textoObrigatorio(req.body.nome, 'nome', 120);
  const email = req.body.email === undefined ? atual.rows[0].email : emailValido(req.body.email);
  const perfil = req.body.perfil === undefined ? atual.rows[0].perfil : valorPermitido(req.body.perfil, PERFIS, 'perfil');
  const ativo = req.body.ativo === undefined ? atual.rows[0].ativo : booleanoValido(req.body.ativo, 'ativo');
  const senhaHash = req.body.senha === undefined ? atual.rows[0].senha_hash : await bcrypt.hash(senhaValida(req.body.senha), 12);

  const resultado = await executar(
    `UPDATE usuarios SET nome = $1, email = $2, perfil = $3, ativo = $4, senha_hash = $5,
       atualizado_em = CURRENT_TIMESTAMP WHERE id = $6 RETURNING ${CAMPOS_PUBLICOS}`,
    [nome, email, perfil, ativo, senhaHash, id],
  );
  res.json(resultado.rows[0]);
}

async function desativar(req, res) {
  const id = idValido(req.params.id);
  if (id === Number(req.usuario.id)) throw new AppError('Você não pode desativar o próprio usuário.');
  const resultado = await executar(
    `UPDATE usuarios SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP
     WHERE id = $1 AND ativo = TRUE RETURNING id`,
    [id],
  );
  if (!resultado.rowCount) throw new AppError('Usuário não encontrado ou já inativo.', 404);
  res.status(204).send();
}

module.exports = { listar, buscar, criar, atualizar, desativar };
