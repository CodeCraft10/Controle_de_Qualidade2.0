<?php
declare(strict_types=1);

function camposCadastro(string $pagina): array
{
    $nome = ['nome', 'Nome', 'text', 'required maxlength="120"'];
    $codigo = ['codigo', 'Código', 'text', 'required maxlength="50"'];
    $descricao = ['descricao', 'Descrição', 'textarea', 'maxlength="1000"'];
    return match ($pagina) {
        'produtos' => [$codigo, $nome, $descricao],
        'lotes' => [$codigo, ['produto_id', 'Produto', 'select'], ['quantidade', 'Quantidade', 'number', 'required min="1"'], ['data_fabricacao', 'Data de fabricação', 'date']],
        'criterios' => [$nome, $descricao, ['tipo', 'Tipo', 'select'], ['valor_minimo', 'Mínimo (numérico)', 'number', 'step="any"'], ['valor_maximo', 'Máximo (numérico)', 'number', 'step="any"']],
        'checklists' => [$nome, $descricao],
        'inspetores' => [$nome, ['email', 'E-mail', 'email', 'required maxlength="180"'], ['senha', 'Senha', 'password', 'minlength="8" maxlength="72" autocomplete="new-password"']],
    };
}

function itensChecklist(): array
{
    $itens = [];
    foreach ($_POST['criterios'] ?? [] as $criterio) {
        $codigo = id($criterio);
        $itens[$codigo] = [
            'criterio_id' => $codigo,
            'obrigatorio' => isset($_POST['obrigatorios'][$codigo]),
        ];
    }
    if (!$itens) {
        throw new RuntimeException('Selecione ao menos um critério.', 400);
    }
    return array_values($itens);
}

function cadastro(string $pagina, string $titulo, bool $post): void
{
    $rota = $pagina === 'inspetores' ? '/usuarios' : '/' . $pagina;
    $codigo = isset($_GET['id']) ? id($_GET['id']) : null;
    $novo = ($_GET['novo'] ?? '') === '1';
    $podeEditar = $pagina === 'inspetores' ? admin() : gestor();
    $campos = camposCadastro($pagina);
    $detalhe = $codigo ? $rota . '/' . $codigo : null;
    $registro = $detalhe ? api($detalhe) : [];
    if ($pagina === 'inspetores' && $registro && $registro['perfil'] !== 'INSPETOR') {
        throw new RuntimeException('Conta de inspetor não encontrada.', 404);
    }
    if (($novo || $post) && !$podeEditar) {
        throw new RuntimeException('Seu perfil pode apenas consultar.', 403);
    }
    if ($post) {
        $acao = $_POST['acao'] ?? 'salvar';
        if ($acao === 'desativar' && $detalhe) {
            api($detalhe, 'DELETE');
            $_SESSION['aviso'] = 'Cadastro desativado.';
            ir($pagina);
        }
        if ($acao === 'itens' && $pagina === 'checklists' && $detalhe) {
            api($detalhe . '/itens', 'PUT', ['itens' => itensChecklist()]);
            $_SESSION['aviso'] = 'Itens atualizados.';
            ir($pagina, ['id' => $codigo]);
        }
        if ($acao !== 'salvar' || (!$novo && !$detalhe)) {
            throw new RuntimeException('Ação inválida.', 400);
        }
        $dados = [];
        foreach ($campos as [$chave]) {
            $valor = $_POST[$chave] ?? '';
            if ($chave !== 'senha' || $valor !== '' || $novo) {
                $dados[$chave] = $valor === '' && $chave !== 'senha' ? null : $valor;
            }
        }
        if ($pagina === 'lotes') {
            $dados['quantidade'] = id($dados['quantidade']);
            if (!$novo && (string) $dados['produto_id'] === (string) $registro['produto_id']) {
                unset($dados['produto_id']);
            }
        }
        if ($novo && $pagina === 'inspetores') {
            $dados['perfil'] = 'INSPETOR';
        }
        if ($novo && $pagina === 'checklists') {
            $dados['itens'] = itensChecklist();
        }
        $salvo = api($novo ? $rota : $detalhe, $novo ? 'POST' : 'PUT', $dados);
        $_SESSION['aviso'] = 'Cadastro salvo.';
        ir($pagina, ['id' => $salvo['id']]);
    }

    if (!$codigo && !$novo) {
        $registros = consultar($rota, $pagina === 'inspetores' ? ['perfil' => 'INSPETOR'] : (gestor() ? ['todos' => 'true'] : []));
        $busca = filtros(['busca'])['busca'] ?? '';
        $registros = array_filter($registros, fn ($item) => mb_stripos(implode(' ', [
            $item['nome'] ?? '', $item['codigo'] ?? '', $item['produto_nome'] ?? '', $item['email'] ?? '',
        ]), $busca) !== false);
        require __DIR__ . '/../views/cadastrosLista.php';
        return;
    }
    $produtos = $pagina === 'lotes' && $podeEditar ? opcoes(api('/produtos')) : [];
    if (isset($registro['produto_id'])) {
        $produtos[$registro['produto_id']] ??= $registro['produto_nome'];
    }
    $criterios = $pagina === 'checklists' && $podeEditar ? opcoes(api('/criterios')) : [];
    foreach ($registro['itens'] ?? [] as $item) {
        $criterios[$item['criterio_id']] ??= $item['nome'];
    }
    require __DIR__ . '/../views/cadastro.php';
}
