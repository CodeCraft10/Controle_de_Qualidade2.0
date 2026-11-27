const bcrypt = require('bcryptjs');
const { getPool } = require('../src/config/database');
const { validarAmbiente } = require('../src/config/env');

async function seed() {
  validarAmbiente();
  const nome = process.env.ADMIN_NOME || 'Administrador';
  const email = String(process.env.ADMIN_EMAIL || '').trim().toLowerCase();
  const senha = process.env.ADMIN_PASSWORD;

  if (!email || !senha || senha.length < 8) {
    throw new Error('Defina ADMIN_EMAIL e ADMIN_PASSWORD com ao menos 8 caracteres.');
  }

  const senhaHash = await bcrypt.hash(senha, 12);
  await getPool().query(
    `INSERT INTO usuarios (nome, email, senha_hash, perfil)
     VALUES ($1, $2, $3, 'ADMIN')
     ON CONFLICT (email) DO NOTHING`,
    [nome, email, senhaHash],
  );
  await getPool().end();
  console.log('Usuário administrador configurado.');
}

seed().catch((erro) => {
  console.error('Erro ao executar seed:', erro.message);
  process.exit(1);
});
