const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const bcrypt = require('bcryptjs');
const request = require('supertest');
const { newDb } = require('pg-mem');

const pastaUploads = fs.mkdtempSync(path.join(os.tmpdir(), 'cq-api-'));
process.env.NODE_ENV = 'test';
process.env.DATABASE_URL = 'postgresql://teste:teste@localhost/teste';
process.env.JWT_SECRET = 'chave-de-testes-com-mais-de-trinta-e-dois-caracteres';
process.env.UPLOAD_DIR = pastaUploads;
process.env.MAX_FILE_SIZE = '1024';

const { definirPool } = require('../src/config/database');
const { criarApp } = require('../src/app');

const memoria = newDb({ autoCreateForeignKeyIndices: true });
const adaptador = memoria.adapters.createPg();
const pool = new adaptador.Pool();
definirPool(pool);
const app = criarApp();

async function prepararBanco() {
  const primeira = fs.readFileSync(path.resolve('database/migrations/001_inicial.sql'), 'utf8')
    .replace("('PENDENTE', 'EM_INSPECAO', 'APROVADO', 'REPROVADO')", "('PENDENTE', 'EM_INSPECAO', 'INSPECIONADO', 'APROVADO', 'REPROVADO')");
  memoria.public.none(primeira);
  const senhaHash = await bcrypt.hash('Senha123!', 4);
  await pool.query(
    `INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES
      ('Administrador', 'admin@teste.com', $1, 'ADMIN'),
      ('Inspetor', 'inspetor@teste.com', $1, 'INSPETOR')`, [senhaHash],
  );
}

test.before(prepararBanco);
test.after(async () => {
  await pool.end();
  fs.rmSync(pastaUploads, { recursive: true, force: true });
});

test('executa o fluxo principal da API e bloqueia operações inválidas', async () => {
  const semToken = await request(app).get('/api/produtos');
  assert.equal(semToken.status, 401);

  const loginInvalido = await request(app).post('/api/auth/login').send({
    email: 'admin@teste.com', senha: 'senha-errada',
  });
  assert.equal(loginInvalido.status, 401);

  const loginAdmin = await request(app).post('/api/auth/login').send({
    email: 'admin@teste.com', senha: 'Senha123!',
  });
  assert.equal(loginAdmin.status, 200);
  const admin = loginAdmin.body.token;

  const produto = await request(app).post('/api/produtos').set('Authorization', `Bearer ${admin}`).send({
    codigo: 'PRD-01', nome: 'Produto de teste',
  });
  assert.equal(produto.status, 201);

  const lote = await request(app).post('/api/lotes').set('Authorization', `Bearer ${admin}`).send({
    produto_id: produto.body.id, codigo: 'LOTE-01', quantidade: 20,
  });
  assert.equal(lote.status, 201);

  const criterio = await request(app).post('/api/criterios').set('Authorization', `Bearer ${admin}`).send({
    nome: 'Embalagem íntegra', tipo: 'BOOLEANO',
  });
  assert.equal(criterio.status, 201);

  const checklist = await request(app).post('/api/checklists').set('Authorization', `Bearer ${admin}`).send({
    nome: 'Checklist de recebimento',
    itens: [{ criterio_id: criterio.body.id, obrigatorio: true }],
  });
  assert.equal(checklist.status, 201);
  const itemId = checklist.body.itens[0].id;

  const inspetor = await pool.query("SELECT id FROM usuarios WHERE perfil = 'INSPETOR'");
  const inspecao = await request(app).post('/api/inspecoes').set('Authorization', `Bearer ${admin}`).send({
    lote_id: lote.body.id, checklist_id: checklist.body.id, inspetor_id: inspetor.rows[0].id,
  });
  assert.equal(inspecao.status, 201);

  const incompleta = await request(app)
    .post(`/api/inspecoes/${inspecao.body.id}/finalizar`).set('Authorization', `Bearer ${admin}`);
  assert.equal(incompleta.status, 409);
  assert.match(incompleta.body.mensagem, /sem resposta/);

  const loginInspetor = await request(app).post('/api/auth/login').send({
    email: 'inspetor@teste.com', senha: 'Senha123!',
  });
  const tokenInspetor = loginInspetor.body.token;
  const semPermissao = await request(app).post('/api/produtos').set('Authorization', `Bearer ${tokenInspetor}`).send({
    codigo: 'NEGADO', nome: 'Sem permissão',
  });
  assert.equal(semPermissao.status, 403);

  const resposta = await request(app)
    .put(`/api/inspecoes/${inspecao.body.id}/respostas/${itemId}`)
    .set('Authorization', `Bearer ${tokenInspetor}`)
    .send({ valor: false, conforme: false, observacao: 'Embalagem danificada' });
  assert.equal(resposta.status, 200);

  const finalizada = await request(app)
    .post(`/api/inspecoes/${inspecao.body.id}/finalizar`).set('Authorization', `Bearer ${tokenInspetor}`);
  assert.equal(finalizada.status, 200);
  assert.equal(finalizada.body.status, 'FINALIZADA');

  const segundaFinalizacao = await request(app)
    .post(`/api/inspecoes/${inspecao.body.id}/finalizar`).set('Authorization', `Bearer ${tokenInspetor}`);
  assert.equal(segundaFinalizacao.status, 409);

  const naoConformidade = await request(app).post('/api/nao-conformidades')
    .set('Authorization', `Bearer ${tokenInspetor}`).send({
      inspecao_id: inspecao.body.id,
      resposta_id: resposta.body.id,
      descricao: 'Embalagem rasgada',
      severidade: 'MEDIA',
    });
  assert.equal(naoConformidade.status, 201);

  const arquivoInvalido = await request(app)
    .post(`/api/nao-conformidades/${naoConformidade.body.id}/evidencias`)
    .set('Authorization', `Bearer ${tokenInspetor}`)
    .attach('arquivo', Buffer.from('arquivo perigoso'), { filename: 'foto.png', contentType: 'image/png' });
  assert.equal(arquivoInvalido.status, 400);

  const pngMinimo = Buffer.from('89504e470d0a1a0a0000000d49484452', 'hex');
  const evidencia = await request(app)
    .post(`/api/nao-conformidades/${naoConformidade.body.id}/evidencias`)
    .set('Authorization', `Bearer ${tokenInspetor}`)
    .attach('arquivo', pngMinimo, { filename: 'evidencia.png', contentType: 'image/png' });
  assert.equal(evidencia.status, 201);

  const historico = await request(app).get('/api/inspecoes').set('Authorization', `Bearer ${admin}`);
  assert.equal(historico.status, 200);
  assert.equal(historico.body.total, 1);

  const indicadores = await request(app).get('/api/relatorios/indicadores').set('Authorization', `Bearer ${admin}`);
  assert.equal(indicadores.status, 200);
  assert.equal(indicadores.body.inspecoes.finalizadas, 1);
});

test('rejeita arquivo acima do limite configurado', async () => {
  const login = await request(app).post('/api/auth/login').send({ email: 'admin@teste.com', senha: 'Senha123!' });
  const nc = await pool.query('SELECT id FROM nao_conformidades LIMIT 1');
  const resposta = await request(app)
    .post(`/api/nao-conformidades/${nc.rows[0].id}/evidencias`)
    .set('Authorization', `Bearer ${login.body.token}`)
    .attach('arquivo', Buffer.alloc(2048, 1), { filename: 'grande.jpg', contentType: 'image/jpeg' });
  assert.equal(resposta.status, 400);
  assert.match(resposta.body.mensagem, /tamanho máximo/);
});
