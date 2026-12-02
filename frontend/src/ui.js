export const escapar = (valor) => String(valor ?? '').replace(/[&<>"']/g, (letra) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[letra]));

export const rotulo = (valor) => String(valor ?? '—').toLowerCase().replaceAll('_', ' ');
export const ativo = (valor) => [true, 1, '1', 't', 'true'].includes(valor);
export const selo = (valor) => '<span class="selo">' + escapar(rotulo(valor)) + '</span>';
export function data(valor) {
  if (!valor) return '—';
  const momento = new Date(valor);
  return Number.isNaN(momento.getTime()) ? String(valor) : momento.toLocaleString('pt-BR');
}

export function cabecalho(titulo, descricao, acao = '') {
  return `<header class="pagina-titulo"><div><h1>${escapar(titulo)}</h1><p>${escapar(descricao)}</p></div>${acao}</header>`;
}

export function tabela(colunas, linhas) {
  if (!linhas.length) return '<p class="vazio">Nenhum registro encontrado.</p>';
  return `<div class="tabela" tabindex="0" role="region" aria-label="Registros"><table><thead><tr>${colunas.map((coluna) => `<th scope="col">${escapar(coluna)}</th>`).join('')}</tr></thead><tbody>${linhas.map((linha) => `<tr>${linha.map((celula) => `<td>${celula}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
}

export function opcoes(registros, selecionado, texto = (item) => item.nome) {
  return registros.map((item) => `<option value="${escapar(item.id)}" ${String(item.id) === String(selecionado) ? 'selected' : ''}>${escapar(texto(item))}</option>`).join('');
}

export function mensagem(alvo, texto, erro = false) {
  if (!alvo) return;
  alvo.classList.toggle('erro', erro);
  alvo.textContent = texto;
}

export async function enviar(form, acao) {
  const aviso = form.querySelector('[role="status"]');
  if (form.dataset.enviando) return;
  form.dataset.enviando = 'true';
  const botoes = [...form.querySelectorAll('button:not(:disabled)')];
  botoes.forEach((botao) => { botao.disabled = true; });
  mensagem(aviso, 'Aguarde…');
  try {
    await acao(new FormData(form));
  } catch (erro) {
    mensagem(aviso, erro.message, true);
  } finally {
    delete form.dataset.enviando;
    botoes.forEach((botao) => { botao.disabled = false; });
  }
}

export function baixar(blob, nome) {
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = nome;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
