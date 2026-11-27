const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');
const { executar } = require('../config/database');
const { env } = require('../config/env');
const AppError = require('../utils/AppError');
const { emailValido } = require('../utils/validacao');

async function login(req, res) {
  const email = emailValido(req.body.email);
  const senha = req.body.senha;
  if (typeof senha !== 'string' || !senha || senha.length > 72) {
    throw new AppError('E-mail ou senha inválidos.', 401);
  }
  const resultado = await executar(
    'SELECT id, nome, email, senha_hash, perfil, ativo FROM usuarios WHERE email = $1',
    [email],
  );
  const usuario = resultado.rows[0];

  if (!usuario || !usuario.ativo || !(await bcrypt.compare(senha, usuario.senha_hash))) {
    throw new AppError('E-mail ou senha inválidos.', 401);
  }

  const token = jwt.sign({ perfil: usuario.perfil }, env.jwtSecret, {
    subject: String(usuario.id),
    expiresIn: env.jwtExpiresIn,
  });

  res.json({
    token,
    usuario: { id: usuario.id, nome: usuario.nome, email: usuario.email, perfil: usuario.perfil },
  });
}

function perfil(req, res) {
  res.json(req.usuario);
}

module.exports = { login, perfil };
