const jwt = require('jsonwebtoken');
const { env } = require('../config/env');
const { executar } = require('../config/database');
const AppError = require('../utils/AppError');
const asyncHandler = require('../utils/asyncHandler');

const autenticar = asyncHandler(async (req, _res, next) => {
  const cabecalho = req.headers.authorization;
  if (!cabecalho || !cabecalho.startsWith('Bearer ')) {
    throw new AppError('Token de autenticação não informado.', 401);
  }

  let dados;
  try {
    dados = jwt.verify(cabecalho.slice(7), env.jwtSecret);
  } catch {
    throw new AppError('Token inválido ou expirado.', 401);
  }

  const resultado = await executar(
    'SELECT id, nome, email, perfil FROM usuarios WHERE id = $1 AND ativo = TRUE',
    [dados.sub],
  );
  if (!resultado.rowCount) throw new AppError('Usuário não encontrado ou inativo.', 401);

  req.usuario = resultado.rows[0];
  next();
});

function autorizar(...perfis) {
  return (req, _res, next) => {
    if (!req.usuario || !perfis.includes(req.usuario.perfil)) {
      return next(new AppError('Você não tem permissão para acessar este recurso.', 403));
    }
    return next();
  };
}

module.exports = { autenticar, autorizar };
