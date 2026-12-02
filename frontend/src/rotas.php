<?php
declare(strict_types=1);

require_once __DIR__ . '/controllers/cadastrosController.php';
require_once __DIR__ . "/controllers/inspecoesController.php";
require_once __DIR__ . "/controllers/ocorrenciasController.php";
require_once __DIR__ . "/controllers/relatoriosController.php";

$rotas = [];
foreach (['produtos' => 'Produtos', 'lotes' => 'Lotes', 'criterios' => 'Critérios', 'checklists' => 'Checklists', 'inspetores' => 'Inspetores'] as $recurso => $nome) {
    $rotas[$recurso] = [$nome, fn ($post) => cadastro($recurso, $nome, $post), $recurso === 'inspetores'];
}
$rotas["inspecoes"] = ["Inspeções", "inspecoes", false];
$rotas["historico"] = ["Histórico", fn ($post) => inspecoes($post, true), false];
$rotas["nao-conformidades"] = ["Não conformidades", "ocorrencias", false];
$rotas["painel"] = ["Painel", fn () => relatorio(true), true];
$rotas["relatorios"] = ["Relatórios", fn () => relatorio(false), true];
return $rotas;
