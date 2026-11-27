const fs = require('node:fs/promises');
const path = require('node:path');
const { getPool } = require('../src/config/database');
const { validarAmbiente } = require('../src/config/env');

async function migrar() {
  validarAmbiente();
  const pasta = path.resolve('database/migrations');
  const arquivos = (await fs.readdir(pasta)).filter((nome) => nome.endsWith('.sql')).sort();
  const pool = getPool();

  await pool.query(`
    CREATE TABLE IF NOT EXISTS migrations (
      nome VARCHAR(255) PRIMARY KEY,
      executada_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
    )
  `);

  for (const arquivo of arquivos) {
    const existente = await pool.query('SELECT 1 FROM migrations WHERE nome = $1', [arquivo]);
    if (existente.rowCount) continue;

    const sql = await fs.readFile(path.join(pasta, arquivo), 'utf8');
    const cliente = await pool.connect();
    try {
      await cliente.query('BEGIN');
      await cliente.query(sql);
      await cliente.query('INSERT INTO migrations (nome) VALUES ($1)', [arquivo]);
      await cliente.query('COMMIT');
      console.log(`Migração executada: ${arquivo}`);
    } catch (erro) {
      await cliente.query('ROLLBACK');
      throw erro;
    } finally {
      cliente.release();
    }
  }

  await pool.end();
}

migrar().catch((erro) => {
  console.error('Erro ao executar migrações:', erro.message);
  process.exit(1);
});
