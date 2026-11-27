const { Pool } = require('pg');
const { env } = require('./env');

let pool;

function getPool() {
  if (!pool) {
    pool = new Pool({ connectionString: env.databaseUrl });
    pool.on('error', (erro) => console.error('Erro inesperado no PostgreSQL:', erro.message));
  }
  return pool;
}

function definirPool(novoPool) {
  pool = novoPool;
}

async function executar(texto, parametros = [], cliente = null) {
  return (cliente || getPool()).query(texto, parametros);
}

async function transacao(callback) {
  const cliente = await getPool().connect();
  try {
    await cliente.query('BEGIN');
    const resultado = await callback(cliente);
    await cliente.query('COMMIT');
    return resultado;
  } catch (erro) {
    await cliente.query('ROLLBACK');
    throw erro;
  } finally {
    cliente.release();
  }
}

module.exports = { getPool, definirPool, executar, transacao };
