<?php
declare(strict_types=1);

function inspecoes(bool $post, bool $historico = false): void
{
    $codigo = !$historico && isset($_GET['id']) ? id($_GET['id']) : null;
    $rota = '/inspecoes' . ($codigo ? '/' . $codigo : '');
    if ($post) {
        $acao = $_POST['acao'] ?? '';
        if ($acao === 'abrir' && !$codigo && !$historico) {
            $dados = array_intersect_key($_POST, array_flip(['lote_id', 'checklist_id', 'inspetor_id', 'observacao']));
            $inspecao = api($rota, 'POST', $dados);
            ir('inspecoes', ['id' => $inspecao['id']]);
        }
        if ($acao === 'responder' && $codigo) {
            $item = id($_POST['item'] ?? null);
            $checklist = api('/checklists/' . api($rota)['checklist_id']);
            $criterio = array_column($checklist['itens'], null, 'id')[$item] ?? null;
            if (!$criterio) {
                throw new RuntimeException('Item fora do checklist.', 400);
            }
            $valor = $_POST['valor'] ?? null;
            $dados = [
                'valor' => $criterio['tipo'] === 'BOOLEANO' && in_array($valor, ['0', '1'], true) ? $valor === '1' : $valor,
                'observacao' => $_POST['observacao'] ?? '',
            ];
            if (in_array($_POST['conforme'] ?? null, ['0', '1'], true)) {
                $dados['conforme'] = $_POST['conforme'] === '1';
            }
            api($rota . '/respostas/' . $item, 'PUT', $dados);
            $_SESSION['aviso'] = 'Resposta salva.';
            ir('inspecoes', ['id' => $codigo]);
        }
        if ($acao === 'finalizar' && $codigo && ($_POST['conferi'] ?? null) === '1') {
            api($rota . '/finalizar', 'POST');
            $_SESSION['aviso'] = 'Inspeção finalizada.';
            ir('inspecoes', ['id' => $codigo]);
        }
        throw new RuntimeException('Confira os dados antes de enviar.', 400);
    }

    if ($codigo) {
        $inspecao = api($rota);
        $checklist = api('/checklists/' . $inspecao['checklist_id']);
        $ocorrencias = consultar('/nao-conformidades', ['inspecao_id' => $codigo]);
        // A API traz a ordem do item mesmo quando ainda não há resposta.
        $respostas = array_column($inspecao['respostas'], null, 'ordem');
        $pendentes = array_filter($checklist['itens'], fn ($item) => $item['obrigatorio'] && empty($respostas[$item['ordem']]['id']));
        require __DIR__ . '/../views/inspecao.php';
        return;
    }
    $pagina = $historico ? 'historico' : 'inspecoes';
    $filtros = filtros(['de', 'ate', 'lote_id', 'inspetor_id', 'status']);
    validarPeriodo($filtros);
    $numero = isset($_GET['numero']) ? id($_GET['numero']) : 1;
    $lista = consultar('/inspecoes', ['pagina' => $numero, 'limite' => 15] + $filtros);
    $lotes = consultar('/lotes', gestor() ? ['todos' => 'true'] : []);
    $inspetores = gestor() ? consultar('/usuarios', ['perfil' => 'INSPETOR']) : [];
    $novo = !$historico && ($_GET['novo'] ?? null) === '1';
    $checklists = $novo ? api('/checklists') : [];
    require __DIR__ . '/../views/inspecoesLista.php';
}
