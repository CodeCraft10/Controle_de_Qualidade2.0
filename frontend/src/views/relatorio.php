<?php $pagina = $painel ? 'painel' : 'relatorios'; ?>
<header class="pagina-titulo"><h1><?= $painel ? 'Painel de qualidade' : 'Relatório de inspeções' ?></h1></header>
<form method="get" class="card">
    <input type="hidden" name="pagina" value="<?= e($pagina) ?>">
    <div class="grade"><?php camposPeriodo($filtros); ?></div>
    <div class="acoes">
        <button>Aplicar filtros</button>
        <?php if (!$painel && $registros): ?><?= linkPara('relatorios', 'Exportar CSV', $filtros + ['formato' => 'csv']) ?><?php endif; ?>
    </div>
</form>
<?php if ($painel): ?>
<div class="grade indicadores">
    <?php $cards = [
        'Inspeções registradas' => $indicadores['inspecoes']['total'],
        'Inspeções em andamento' => $indicadores['inspecoes']['em_andamento'],
        'Taxa de conclusão' => $indicadores['inspecoes']['taxa_conclusao'] . '%',
        'Taxa de conformidade' => $indicadores['qualidade']['taxa_conformidade'] . '%',
    ]; ?>
    <?php foreach ($cards as $nome => $valor): ?>
        <section class="card"><h2><?= e($nome) ?></h2><strong><?= e($valor) ?></strong></section>
    <?php endforeach; ?>
</div>
<section class="card">
    <h2>Inspeções por dia</h2>
    <?php $dias = array_slice($series['por_dia'], -14); ?>
    <?php if ($dias): ?>
        <?php $maximo = max(1, ...array_column($dias, 'total')); ?>
        <ul class="grafico">
        <?php foreach ($dias as $dia): ?>
            <li><span><?= e($dia['data']) ?></span>
                <meter min="0" max="<?= e($maximo) ?>" value="<?= e($dia['total']) ?>" aria-label="Total de inspeções em <?= e($dia['data']) ?>"></meter>
                <span><?= e($dia['total']) ?> no total · <?= e($dia['finalizadas']) ?> finalizada(s)</span></li>
        <?php endforeach; ?>
        </ul>
    <?php else: ?><p>Não há inspeções no período.</p><?php endif; ?>
</section>
<section class="card"><h2>Resultados por produto</h2>
    <?php tabela(['Produto', 'Inspeções', 'Respostas', 'Respostas não conformes'], array_map(fn ($item) => [
        e($item['produto']), e($item['inspecoes']), e($item['respostas']), e($item['nao_conformes']),
    ], $series['por_produto'])); ?>
</section>
<section class="card"><h2>Não conformidades por severidade</h2>
    <?php tabela(['Severidade', 'Situação', 'Total'], array_map(fn ($item) => [
        e($item['severidade']), e($item['status']), e($item['total']),
    ], $indicadores['nao_conformidades'])); ?>
</section>
<?php else: ?>
<section class="card">
    <?php tabela(['Inspeção', 'Lote', 'Produto', 'Inspetor', 'Situação', 'Início', 'Ocorrências'], array_map(fn ($item) => [
        linkPara('inspecoes', '#' . $item['id'], ['id' => $item['id']]), e($item['lote']), e($item['produto']),
        e($item['inspetor']), e($item['status']), e(dataTela($item['iniciada_em'])), e($item['nao_conformidades']),
    ], $registros)); ?>
</section>
<?php endif; ?>
