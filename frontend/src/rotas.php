<?php
declare(strict_types=1);

require_once __DIR__ . '/controllers/cadastrosController.php';

$rotas = [];
foreach (['produtos' => 'Produtos', 'lotes' => 'Lotes', 'criterios' => 'Critérios', 'checklists' => 'Checklists', 'inspetores' => 'Inspetores'] as $pagina => $titulo) {
    $rotas[$pagina] = [$titulo, fn ($post) => cadastro($pagina, $titulo, $post), $pagina === 'inspetores'];
}
return $rotas;
