const { criarApp } = require('./app');
const { env, validarAmbiente } = require('./config/env');
const { getPool } = require('./config/database');

async function iniciar() {
  validarAmbiente();
  await getPool().query('SELECT 1');

  criarApp().listen(env.port, () => {
    console.log(`API iniciada na porta ${env.port}`);
  });
}

iniciar().catch((erro) => {
  console.error('Não foi possível iniciar a API:', erro.message);
  process.exit(1);
});
