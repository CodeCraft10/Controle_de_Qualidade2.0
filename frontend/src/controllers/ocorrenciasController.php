<?php
declare(strict_types=1);

function ocorrencias(bool $post): void
{
    $codigo = isset($_GET['id']) ? id($_GET['id']) : null;
    $inspecaoId = isset($_GET['inspecao']) ? id($_GET['inspecao']) : null;
    $rota = '/nao-conformidades' . ($codigo ? '/' . $codigo : '');
    $situacoes = ['ABERTA' => 'Aberta', 'EM_ANALISE' => 'Em análise', 'RESOLVIDA' => 'Resolvida'];
    $severidades = ['BAIXA' => 'Baixa', 'MEDIA' => 'Média', 'ALTA' => 'Alta', 'CRITICA' => 'Crítica'];
    if ($post) {
        $acao = $_POST['acao'] ?? '';
        if ($acao === 'criar' && !$codigo && $inspecaoId) {
            $ocorrencia = api($rota, 'POST', [
                'inspecao_id' => $inspecaoId,
                'resposta_id' => ($_POST['resposta_id'] ?? '') ?: null,
                'descricao' => $_POST['descricao'] ?? '',
                'severidade' => $_POST['severidade'] ?? '',
            ]);
            ir('nao-conformidades', ['id' => $ocorrencia['id']]);
        }
        if ($acao === 'situacao' && $codigo && gestor()) {
            api($rota . '/status', 'PATCH', ['status' => $_POST['status'] ?? '']);
            $_SESSION['aviso'] = 'Situação atualizada.';
            ir('nao-conformidades', ['id' => $codigo]);
        }
        if ($acao === 'foto' && $codigo) {
            $arquivo = $_FILES['arquivo'] ?? [];
            if (($arquivo['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
                throw new RuntimeException('Não foi possível receber a foto. Confira o tamanho do arquivo.', 400);
            }
            api($rota . '/evidencias', 'POST', ['arquivo' => new CURLFile($arquivo['tmp_name'], 'application/octet-stream', $arquivo['name'])]);
            $_SESSION['aviso'] = 'Foto enviada.';
            ir('nao-conformidades', ['id' => $codigo]);
        }
        throw new RuntimeException('Ação indisponível.', 403);
    }
    if ($codigo && isset($_GET['foto'])) {
        $foto = api($rota . '/evidencias/' . id($_GET['foto']), 'GET', null, true);
        if (!in_array($foto['tipo'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('Formato de imagem inválido.', 502);
        }
        header('Content-Type: ' . $foto['tipo']);
        if (($_GET['baixar'] ?? '') === '1') {
            $extensao = explode('/', $foto['tipo'])[1];
            header('Content-Disposition: attachment; filename="evidencia-' . id($_GET['foto']) . '.' . $extensao . '"');
        }
        echo $foto['conteudo'];
        exit;
    }
    $registro = $codigo ? api($rota) : null;
    $inspecao = $inspecaoId && !$codigo ? api('/inspecoes/' . $inspecaoId) : null;
    $filtros = filtros(['status', 'busca']);
    $lista = [];
    if (!$registro && !$inspecao) {
        $lista = consultar($rota, array_intersect_key($filtros, ['status' => true]));
        $lista = array_filter($lista, fn ($item) => mb_stripos($item['descricao'] . ' ' . $item['inspecao_id'], $filtros['busca'] ?? '') !== false);
    }
    require __DIR__ . '/../views/ocorrencias.php';
}
