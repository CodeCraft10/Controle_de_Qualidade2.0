const fs = require('node:fs/promises');
const path = require('node:path');
const crypto = require('node:crypto');
const { executar } = require('../config/database');
const { env } = require('../config/env');
const AppError = require('../utils/AppError');
const { idValido } = require('../utils/validacao');
const { obterInspecao } = require('./naoConformidadesController');

function detectarImagem(buffer) {
  if (buffer.length >= 3 && buffer[0] === 0xff && buffer[1] === 0xd8 && buffer[2] === 0xff) {
    return { mime: 'image/jpeg', extensao: '.jpg' };
  }
  if (buffer.length >= 8 && buffer.subarray(0, 8).equals(Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]))) {
    return { mime: 'image/png', extensao: '.png' };
  }
  if (buffer.length >= 12 && buffer.subarray(0, 4).toString() === 'RIFF' && buffer.subarray(8, 12).toString() === 'WEBP') {
    return { mime: 'image/webp', extensao: '.webp' };
  }
  throw new AppError('Envie uma imagem válida nos formatos JPEG, PNG ou WebP.');
}

async function validarNaoConformidade(id, usuario) {
  const resultado = await executar('SELECT * FROM nao_conformidades WHERE id = $1', [id]);
  if (!resultado.rowCount) throw new AppError('Não conformidade não encontrada.', 404);
  await obterInspecao(resultado.rows[0].inspecao_id, usuario);
  return resultado.rows[0];
}

async function enviar(req, res) {
  const naoConformidadeId = idValido(req.params.id);
  await validarNaoConformidade(naoConformidadeId, req.usuario);
  if (!req.file || !req.file.buffer?.length) throw new AppError('O arquivo da evidência é obrigatório.');
  const tipo = detectarImagem(req.file.buffer);
  const nomeArquivo = `${crypto.randomUUID()}${tipo.extensao}`;
  await fs.mkdir(env.uploadDir, { recursive: true });
  const caminho = path.join(env.uploadDir, nomeArquivo);
  await fs.writeFile(caminho, req.file.buffer, { flag: 'wx' });
  try {
    const resultado = await executar(
      `INSERT INTO evidencias
       (nao_conformidade_id, nome_original, nome_arquivo, mime_type, tamanho, caminho, enviado_por)
       VALUES ($1, $2, $3, $4, $5, $6, $7)
       RETURNING id, nao_conformidade_id, nome_original, mime_type, tamanho, enviado_por, criado_em`,
      [
        naoConformidadeId, path.basename(req.file.originalname).slice(0, 255), nomeArquivo,
        tipo.mime, req.file.size, caminho, req.usuario.id,
      ],
    );
    res.status(201).json(resultado.rows[0]);
  } catch (erro) {
    await fs.unlink(caminho).catch(() => {});
    throw erro;
  }
}

async function baixar(req, res) {
  const id = idValido(req.params.evidenciaId, 'evidencia_id');
  const naoConformidadeId = idValido(req.params.id, 'nao_conformidade_id');
  const resultado = await executar(
    `SELECT e.*, nc.inspecao_id FROM evidencias e
     JOIN nao_conformidades nc ON nc.id = e.nao_conformidade_id
     WHERE e.id = $1 AND e.nao_conformidade_id = $2`, [id, naoConformidadeId],
  );
  if (!resultado.rowCount) throw new AppError('Evidência não encontrada.', 404);
  await obterInspecao(resultado.rows[0].inspecao_id, req.usuario);
  res.type(resultado.rows[0].mime_type);
  res.setHeader('Content-Disposition', `inline; filename="evidencia-${id}${path.extname(resultado.rows[0].nome_arquivo)}"`);
  res.sendFile(path.resolve(resultado.rows[0].caminho), (erro) => {
    if (erro && !res.headersSent) res.status(404).json({ mensagem: 'Arquivo da evidência não encontrado.' });
  });
}

module.exports = { enviar, baixar, detectarImagem };
