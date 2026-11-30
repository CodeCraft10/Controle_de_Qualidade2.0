<?php
declare(strict_types=1);

$admin = ['ADMIN'];
$gestao = ['ADMIN', 'GESTOR'];
$id = '/(?P<id>[^/]+)';

$rotas = [
    ['POST', '/auth/login', [AuthController::class, 'login'], null],
    ['GET', '/auth/perfil', [AuthController::class, 'perfil'], []],
    ['GET', '/inspecoes', [InspecoesController::class, 'listar'], []],
    ['GET', "/inspecoes{$id}", [InspecoesController::class, 'buscar'], []],
    ['POST', '/inspecoes', [InspecoesController::class, 'iniciar'], []],
    ['PUT', "/inspecoes{$id}/respostas/(?P<itemId>[^/]+)", [InspecoesController::class, 'responder'], []],
    ['POST', "/inspecoes{$id}/finalizar", [InspecoesController::class, 'finalizar'], []],
    ['PUT', "/checklists{$id}/itens", [ChecklistsController::class, 'substituirItens'], $gestao],
    ['GET', '/nao-conformidades', [NaoConformidadesController::class, 'listar'], []],
    ['GET', "/nao-conformidades{$id}", [NaoConformidadesController::class, 'buscar'], []],
    ['POST', '/nao-conformidades', [NaoConformidadesController::class, 'criar'], []],
    ['PATCH', "/nao-conformidades{$id}/status", [NaoConformidadesController::class, 'atualizarStatus'], $gestao],
    ['POST', "/nao-conformidades{$id}/evidencias", [EvidenciasController::class, 'enviar'], []],
    ['GET', "/nao-conformidades{$id}/evidencias/(?P<evidenciaId>[^/]+)", [EvidenciasController::class, 'baixar'], []],
    ['GET', '/relatorios/indicadores', [RelatoriosController::class, 'indicadores'], $gestao],
    ['GET', '/relatorios/dashboard', [RelatoriosController::class, 'dadosDashboard'], $gestao],
    ['GET', '/relatorios/inspecoes', [RelatoriosController::class, 'relatorioInspecoes'], $gestao],
];

$cadastros = [
    '/usuarios' => [UsuariosController::class, $gestao, $admin],
    '/produtos' => [ProdutosController::class, [], $gestao],
    '/lotes' => [LotesController::class, [], $gestao],
    '/criterios' => [CriteriosController::class, [], $gestao],
    '/checklists' => [ChecklistsController::class, [], $gestao],
];

foreach ($cadastros as $rota => [$controller, $leitura, $escrita]) {
    $rotas[] = ['GET', $rota, [$controller, 'listar'], $leitura];
    $rotas[] = ['GET', $rota . $id, [$controller, 'buscar'], $leitura];
    $rotas[] = ['POST', $rota, [$controller, 'criar'], $escrita];
    $rotas[] = ['PUT', $rota . $id, [$controller, 'atualizar'], $escrita];
    $rotas[] = ['DELETE', $rota . $id, [$controller, 'desativar'], $escrita];
}

return $rotas;
