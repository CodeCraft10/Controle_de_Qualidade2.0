const path = require('node:path');
require('dotenv').config();

function numeroPositivo(valor, padrao) {
  const numero = Number(valor);
  return Number.isFinite(numero) && numero > 0 ? numero : padrao;
}

const env = {
  nodeEnv: process.env.NODE_ENV || 'development',
  port: numeroPositivo(process.env.PORT, 3000),
  databaseUrl: process.env.DATABASE_URL,
  jwtSecret: process.env.JWT_SECRET,
  jwtExpiresIn: process.env.JWT_EXPIRES_IN || '8h',
  uploadDir: path.resolve(process.env.UPLOAD_DIR || 'uploads'),
  maxFileSize: numeroPositivo(process.env.MAX_FILE_SIZE, 5 * 1024 * 1024),
};

function validarAmbiente() {
  const ausentes = [];
  if (!env.databaseUrl) ausentes.push('DATABASE_URL');
  if (!env.jwtSecret || env.jwtSecret.length < 32) ausentes.push('JWT_SECRET (mínimo de 32 caracteres)');

  if (ausentes.length) {
    throw new Error(`Variáveis de ambiente inválidas: ${ausentes.join(', ')}`);
  }
}

module.exports = { env, validarAmbiente };
