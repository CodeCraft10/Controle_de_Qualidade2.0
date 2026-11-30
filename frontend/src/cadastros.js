import { api, gestor, admin } from './api.js';
import { escapar as e, ativo, cabecalho, tabela, opcoes, selo, enviar } from './ui.js';

const modelos = {
  produtos: ['Produtos', 'Produto', ['codigo', 'nome', 'descricao']],
  lotes: ['Lotes', 'Lote', ['codigo', 'produto_id', 'quantidade', 'data_fabricacao']],
  criterios: ['Critérios', 'Critério', ['nome', 'descricao', 'tipo', 'valor_minimo', 'valor_maximo']],
  checklists: ['Checklists', 'Checklist', ['nome', 'descricao']],
  inspetores: ['Inspetores', 'Inspetor', ['nome', 'email', 'senha']],
};
const rotulos = {
  codigo: 'Código', nome: 'Nome', descricao: 'Descrição', produto_id: 'Produto',
  quantidade: 'Quantidade', data_fabricacao: 'Data de fabricação', tipo: 'Tipo',
  valor_minimo: 'Mínimo', valor_maximo: 'Máximo', email: 'E-mail', senha: 'Senha',
};
const tipos = [
  { id: 'BOOLEANO', nome: 'Sim ou não' },
  { id: 'NUMERICO', nome: 'Numérico' },
  { id: 'TEXTO', nome: 'Texto' },
];
const opcionais = ['descricao', 'data_fabricacao', 'valor_minimo', 'valor_maximo'];

function campo(chave, registro, produtos) {
  const valor = registro?.[chave];
  const label = rotulos[chave];
  if (chave === 'descricao') return `<label>${label}<textarea name="${chave}" maxlength="2000">${e(valor)}</textarea></label>`;
  if (chave === 'produto_id' || chave === 'tipo') {
    const dados = chave === 'tipo' ? tipos : produtos;
    return `<label>${label}<select name="${chave}" required><option value="">Selecione</option>${opcoes(dados, valor)}</select></label>`;
  }
  const tiposInput = {
    email: 'email', senha: 'password', quantidade: 'number', data_fabricacao: 'date',
    valor_minimo: 'number', valor_maximo: 'number',
  };
  const limites = {
    codigo: 'maxlength="50"', nome: 'maxlength="120"', senha: 'minlength="8" maxlength="72" autocomplete="new-password"',
    quantidade: 'min="1" step="1"', valor_minimo: 'step="any"', valor_maximo: 'step="any"',
  };
  return `<label>${label}${chave === 'senha' && registro ? ' (opcional)' : ''}<input
    name="${chave}" type="${tiposInput[chave] || 'text'}" value="${chave === 'senha' ? '' : e(valor)}"
    ${limites[chave] || ''} ${opcionais.includes(chave) || (chave === 'senha' && registro) ? '' : 'required'}></label>`;
}

function itensEditor(form, criterios, itens = []) {
  const destino = form.querySelector('[data-itens]');
  const linha = (item = {}) => `<div class="grade item-checklist">
    <label>Critério<select name="criterio_item" required><option value="">Selecione</option>${opcoes(criterios, item.criterio_id)}</select></label>
    <label class="check"><input type="checkbox" ${item.obrigatorio == null || ativo(item.obrigatorio) ? 'checked' : ''}> Obrigatório</label>
    <button class="secundario" type="button" data-remover>Remover item</button></div>`;
  destino.innerHTML = (itens.length ? itens : [{}]).map(linha).join('');
  form.querySelector('[data-adicionar]').onclick = () => destino.insertAdjacentHTML('beforeend', linha());
  destino.onclick = (evento) => evento.target.closest('[data-remover]')?.closest('.item-checklist').remove();
  return () => {
    const selecionados = [...destino.children].map((item) => ({
      criterio_id: item.querySelector('select').value,
      obrigatorio: item.querySelector('input').checked,
    }));
    if (!selecionados.length) throw new Error('Adicione pelo menos um critério.');
    if (new Set(selecionados.map((item) => item.criterio_id)).size !== selecionados.length) {
      throw new Error('Selecione cada critério apenas uma vez.');
    }
    return selecionados;
  };
}

export function cadastro(recurso) {
  return async function montar(root, id, signal) {
    const [titulo, singular, campos] = modelos[recurso];
    const caminho = recurso === 'inspetores' ? '/usuarios' : '/' + recurso;
    const lista = caminho + (recurso === 'inspetores' ? '?perfil=INSPETOR&todos=true' : gestor() ? '?todos=true' : '');
    const podeEditar = recurso === 'inspetores' ? admin() : gestor();

    if (!id) {
      const registros = await api(lista, { signal });
      const novo = podeEditar ? `<a class="botao" href="#/${recurso}/novo">Novo cadastro</a>` : '';
      root.innerHTML = cabecalho(titulo, 'Consulte os registros e sua situação.', novo) + `
        <section class="card"><label>Buscar<input type="search" placeholder="Nome, código ou e-mail"></label>
        <div data-lista></div></section>`;
      const busca = root.querySelector('input');
      const desenhar = () => {
        const termo = busca.value.trim().toLocaleLowerCase('pt-BR');
        const filtrados = registros.filter((item) => [item.nome, item.codigo, item.email, item.produto_nome]
          .some((valor) => valor?.toLocaleLowerCase('pt-BR').includes(termo)));
        root.querySelector('[data-lista]').innerHTML = tabela(['Registro', 'Informação', 'Situação', ''],
          filtrados.map((item) => [e(item.nome || item.codigo),
            e(item.nome ? item.codigo || item.email || item.tipo || '—' : item.produto_nome),
            selo(ativo(item.ativo) ? item.status || 'ATIVO' : 'INATIVO'),
            `<a href="#/${recurso}/${e(item.id)}">Detalhes</a>`]));
      };
      busca.oninput = desenhar;
      desenhar();
      return;
    }

    const novo = id === 'novo';
    if (novo && !podeEditar) throw new Error('Seu perfil não pode criar este cadastro.');
    const itemPath = caminho + '/' + id;
    const [registro, produtos, criterios] = await Promise.all([
      novo ? null : api(itemPath, { signal }),
      recurso === 'lotes' && podeEditar ? api('/produtos', { signal }) : [],
      recurso === 'checklists' && podeEditar ? api('/criterios', { signal }) : [],
    ]);
    if (recurso === 'inspetores' && registro && registro.perfil !== 'INSPETOR') {
      throw new Error('Esta conta não pertence ao cadastro de inspetores.');
    }
    if (registro?.produto_id && !produtos.some((p) => p.id === registro.produto_id)) {
      produtos.push({ id: registro.produto_id, nome: registro.produto_nome });
    }

    root.innerHTML = cabecalho(novo ? 'Novo cadastro' : registro.nome || registro.codigo,
      singular, `<a href="#/${recurso}">Voltar à lista</a>`) + `
      ${!novo ? `<section class="card"><h2>Dados do cadastro</h2><dl class="grade">
      ${campos.filter((chave) => chave !== 'senha').map((chave) => `<div><dt>${rotulos[chave]}</dt><dd>${e(chave === 'produto_id' ? registro.produto_nome : registro[chave] ?? '—')}</dd></div>`).join('')}
      </dl>${selo(ativo(registro.ativo) ? registro.status || 'ATIVO' : 'INATIVO')}</section>` : ''}
      ${registro?.itens ? `<section class="card"><h2>Itens do checklist</h2>${tabela(['Ordem', 'Critério', 'Obrigatório'],
        registro.itens.map((item) => [e(item.ordem), e(item.nome), ativo(item.obrigatorio) ? 'Sim' : 'Não']))}</section>` : ''}
      ${podeEditar && (novo || ativo(registro.ativo)) ? `<form class="card" data-cadastro><h2>${novo ? 'Preencha os dados' : 'Editar cadastro'}</h2>
      <div class="grade">${campos.map((chave) => campo(chave, registro, produtos)).join('')}</div>
      ${novo && recurso === 'checklists' ? editorMarkup() : ''}<div class="acoes"><button>Salvar cadastro</button></div><p role="status"></p></form>` : ''}
      ${podeEditar && registro && ativo(registro.ativo) ? `<form class="card" data-desativar>
      <button class="secundario">Desativar cadastro</button><p role="status"></p></form>` : ''}
      ${podeEditar && registro?.itens && ativo(registro.ativo) ? `<form class="card" data-checklist>
      <h2>Editar itens</h2><p>Disponível antes do primeiro uso do checklist.</p>${editorMarkup()}
      <button>Salvar itens</button><p role="status"></p></form>` : ''}`;

    const form = root.querySelector('[data-cadastro]');
    if (form) {
      const lerItens = novo && recurso === 'checklists' ? itensEditor(form, criterios) : null;
      if (recurso === 'criterios') {
        const ajustar = () => {
          const numerico = form.elements.tipo.value === 'NUMERICO';
          for (const chave of ['valor_minimo', 'valor_maximo']) {
            const input = form.elements[chave];
            input.closest('label').hidden = !numerico;
          }
        };
        form.elements.tipo.onchange = ajustar;
        ajustar();
      }
      form.onsubmit = (evento) => {
        evento.preventDefault();
        enviar(form, async (dadosForm) => {
          const dados = Object.fromEntries(campos.map((chave) => [chave, dadosForm.get(chave)]));
          for (const chave of opcionais) if (dados[chave] === '') dados[chave] = null;
          if (!dados.senha) delete dados.senha;
          if (recurso === 'inspetores' && novo) dados.perfil = 'INSPETOR';
          if (recurso === 'lotes') dados.quantidade = Number(dados.quantidade);
          if (recurso === 'criterios' && dados.tipo !== 'NUMERICO') {
            dados.valor_minimo = null;
            dados.valor_maximo = null;
          }
          if (lerItens) dados.itens = lerItens();
          const salvo = await api(novo ? caminho : itemPath, { metodo: novo ? 'POST' : 'PUT', dados, signal });
          if (!root.isConnected) return;
          if (novo) location.hash = '#/' + recurso + '/' + salvo.id;
          else {
            await montar(root, id, signal);
            root.querySelector('[data-cadastro] [role="status"]').textContent = 'Cadastro atualizado.';
          }
        });
      };
    }
    const editor = root.querySelector('[data-checklist]');
    if (editor) {
      const ler = itensEditor(editor, criterios, registro.itens);
      editor.onsubmit = (evento) => {
        evento.preventDefault();
        enviar(editor, async () => {
          await api(itemPath + '/itens', { metodo: 'PUT', dados: { itens: ler() }, signal });
          if (root.isConnected) await montar(root, id, signal);
        });
      };
    }
    const desativar = root.querySelector('[data-desativar]');
    if (desativar) desativar.onsubmit = (evento) => {
      evento.preventDefault();
      if (!confirm('Desativar este cadastro?')) return;
      enviar(desativar, async () => {
        await api(itemPath, { metodo: 'DELETE', signal });
        if (root.isConnected) location.hash = '#/' + recurso;
      });
    };
  };
}

function editorMarkup() {
  return '<fieldset><legend>Itens do checklist</legend><div data-itens></div><button type="button" class="secundario" data-adicionar>Adicionar item</button></fieldset>';
}
