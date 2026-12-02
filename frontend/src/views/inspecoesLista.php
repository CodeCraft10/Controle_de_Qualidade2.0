<header class="pagina-titulo">
    <h1><?= $historico ? 'Histórico de inspeções' : 'Inspeções' ?></h1>
    <?php if (!$historico): ?><?= linkPara('inspecoes', 'Nova inspeção', ['novo' => 1]) ?><?php endif; ?>
</header>
<?php if ($novo): ?>
    <form method="post" class="card">
        <h2>Abrir inspeção</h2>
        <?php csrf(); ?>
        <div class="grade">
            <?php
            $disponiveis = array_filter($lotes, fn ($lote) => $lote['ativo'] && in_array($lote['status'], ['PENDENTE', 'INSPECIONADO'], true));
            selecionar('lote_id', 'Lote', opcoes($disponiveis, 'codigo'), $_POST['lote_id'] ?? '', true);
            selecionar('checklist_id', 'Checklist', opcoes($checklists), $_POST['checklist_id'] ?? '', true);
            if (gestor()) {
                selecionar('inspetor_id', 'Inspetor', opcoes(array_filter($inspetores, fn ($inspetor) => $inspetor['ativo'])), $_POST['inspetor_id'] ?? '', true);
            }
            campo('observacao', 'Observação', $_POST['observacao'] ?? '', 'textarea', 'maxlength="1000"');
            ?>
        </div>
        <div class="acoes"><button name="acao" value="abrir">Iniciar inspeção</button></div>
    </form>
<?php endif; ?>
<form method="get" class="card">
    <input type="hidden" name="pagina" value="<?= e($pagina) ?>">
    <div class="grade">
        <?php
        selecionar('lote_id', 'Lote', opcoes($lotes, 'codigo'), $filtros['lote_id'] ?? '', false, 'Todos');
        if (gestor()) selecionar('inspetor_id', 'Inspetor', opcoes($inspetores), $filtros['inspetor_id'] ?? '', false, 'Todos');
        selecionar('status', 'Situação', ['EM_ANDAMENTO' => 'Em andamento', 'FINALIZADA' => 'Finalizada'], $filtros['status'] ?? '', false, 'Todas');
        camposPeriodo($filtros);
        ?>
    </div>
    <div class="acoes"><button>Filtrar</button><?= linkPara($pagina, 'Limpar filtros') ?></div>
</form>
<section class="card">
    <?php tabela(['Lote', 'Produto', 'Inspetor', 'Início', 'Situação'], array_map(fn ($linha) => [
        linkPara('inspecoes', $linha['lote_codigo'], ['id' => $linha['id']]),
        e($linha['produto_nome']), e($linha['inspetor_nome']), e(dataTela($linha['iniciada_em'])), e($linha['status']),
    ], $lista['dados'])); ?>
    <div class="acoes">
        <?php $paginas = max(1, (int) ceil($lista['total'] / $lista['limite'])); ?>
        <?php if ($numero > 1): ?><?= linkPara($pagina, 'Anterior', ['numero' => $numero - 1] + $filtros) ?><?php endif; ?>
        <span>Página <?= e($numero) ?> de <?= e($paginas) ?></span>
        <?php if ($numero < $paginas): ?><?= linkPara($pagina, 'Próxima', ['numero' => $numero + 1] + $filtros) ?><?php endif; ?>
    </div>
</section>
