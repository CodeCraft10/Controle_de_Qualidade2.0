const AppError = require('../utils/AppError');
const multer = require('multer');

function rotaNaoEncontrada(req, _res, next) {
  next(new AppError(`Rota não encontrada: ${req.method} ${req.originalUrl}`, 404));
}

function tratarErro(erro, _req, res, _next) {
  if (erro instanceof multer.MulterError) {
    const mensagem = erro.code === 'LIMIT_FILE_SIZE'
      ? 'O arquivo excede o tamanho máximo permitido.'
      : 'Não foi possível receber o arquivo enviado.';
    return res.status(400).json({ mensagem });
  }
  if (erro.code === '23505') {
    return res.status(409).json({ mensagem: 'Já existe um registro com esses dados.' });
  }
  if (erro.code === '23503') {
    return res.status(409).json({ mensagem: 'A operação viola um relacionamento existente.' });
  }
  if (erro.code === '22P02') {
    return res.status(400).json({ mensagem: 'Um dos valores informados é inválido.' });
  }

  const status = erro instanceof AppError ? erro.status : 500;
  if (status >= 500) console.error(erro);

  const resposta = { mensagem: status >= 500 ? 'Erro interno do servidor.' : erro.message };
  if (erro.detalhes) resposta.detalhes = erro.detalhes;
  return res.status(status).json(resposta);
}

module.exports = { rotaNaoEncontrada, tratarErro };
