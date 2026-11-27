const AppError = require('./AppError');

function textoObrigatorio(valor, campo, maximo = 255) {
  if (typeof valor !== 'string' || !valor.trim()) {
    throw new AppError(`O campo ${campo} é obrigatório.`);
  }
  const texto = valor.trim();
  if (texto.length > maximo) throw new AppError(`O campo ${campo} deve ter no máximo ${maximo} caracteres.`);
  return texto;
}

function textoOpcional(valor, campo, maximo = 1000) {
  if (valor === undefined || valor === null || valor === '') return null;
  if (typeof valor !== 'string') throw new AppError(`O campo ${campo} deve ser um texto.`);
  const texto = valor.trim();
  if (texto.length > maximo) throw new AppError(`O campo ${campo} deve ter no máximo ${maximo} caracteres.`);
  return texto || null;
}

function idValido(valor, campo = 'id') {
  const id = Number(valor);
  if (!Number.isInteger(id) || id <= 0) throw new AppError(`O campo ${campo} é inválido.`);
  return id;
}

function valorPermitido(valor, permitidos, campo) {
  if (!permitidos.includes(valor)) {
    throw new AppError(`O campo ${campo} deve ser: ${permitidos.join(', ')}.`);
  }
  return valor;
}

function emailValido(valor) {
  const email = textoObrigatorio(valor, 'email', 180).toLowerCase();
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) throw new AppError('O e-mail informado é inválido.');
  return email;
}

function senhaValida(valor) {
  if (typeof valor !== 'string' || valor.length < 8 || valor.length > 72) {
    throw new AppError('A senha deve ter entre 8 e 72 caracteres.');
  }
  return valor;
}

function booleanoValido(valor, campo) {
  if (typeof valor !== 'boolean') throw new AppError(`O campo ${campo} deve ser verdadeiro ou falso.`);
  return valor;
}

module.exports = {
  textoObrigatorio, textoOpcional, idValido, valorPermitido, emailValido, senhaValida, booleanoValido,
};
