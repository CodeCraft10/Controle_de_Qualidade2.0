<header class="pagina-titulo">
    <div><h1>Inspeção do lote <?= e($inspecao['lote_codigo']) ?></h1><p><?= e($inspecao['produto_nome']) ?></p></div>
    <?= linkPara('inspecoes', 'Voltar às inspeções') ?>
</header>
<?php $aberta = $inspecao['status'] === 'EM_ANDAMENTO'; ?>
<section class="card">
    <h2><?= e($inspecao['checklist_nome']) ?></h2>
    <p><?= e($inspecao['inspetor_nome']) ?> · <?= e($aberta ? 'Em andamento' : 'Finalizada') ?> · <?= e(dataTela($inspecao['iniciada_em'])) ?></p>
    <p><?= e($inspecao['observacao']) ?></p>
</section>
<?php foreach ($checklist['itens'] as $item): ?>
    <?php
    $resposta = $respostas[$item['ordem']] ?? [];
    $salva = !empty($resposta['id']);
    $valor = match ($item['tipo']) {
        'BOOLEANO' => $salva ? ($resposta['valor_booleano'] ? '1' : '0') : '',
        'NUMERICO' => $resposta['valor_numerico'] ?? '',
        default => $resposta['valor_texto'] ?? '',
    };
    $enviada = (string) ($_POST['item'] ?? '') === (string) $item['id'];
    $limites = $item['tipo'] === 'NUMERICO' && ($item['valor_minimo'] !== null || $item['valor_maximo'] !== null);
    ?>
    <section class="card">
        <h2><?= e($item['nome']) ?></h2>
        <p><?= $item['obrigatorio'] ? 'Obrigatório' : 'Opcional' ?> ·
            <?= $salva ? ($resposta['conforme'] ? 'Conforme' : 'Não conforme') : 'Pendente' ?></p>
        <?php if ($aberta): ?>
            <form method="post" class="grade">
                <?php csrf(); ?>
                <input type="hidden" name="item" value="<?= e($item['id']) ?>">
                <?php
                $valor = $enviada ? ($_POST['valor'] ?? $valor) : $valor;
                if ($item['tipo'] === 'BOOLEANO') {
                    selecionar('valor', 'Valor', ['1' => 'Sim', '0' => 'Não'], $valor, true);
                } else {
                    $numero = $item['tipo'] === 'NUMERICO';
                    campo('valor', 'Valor', $valor, $numero ? 'number' : 'textarea', $numero ? 'required step="any"' : 'required maxlength="2000"');
                }
                if (!$limites) {
                    $conforme = $salva ? ($resposta['conforme'] ? '1' : '0') : '';
                    selecionar('conforme', 'Conformidade', ['1' => 'Conforme', '0' => 'Não conforme'], $enviada ? ($_POST['conforme'] ?? $conforme) : $conforme, true);
                }
                campo('observacao', 'Observação', $enviada ? ($_POST['observacao'] ?? '') : ($resposta['observacao'] ?? ''), 'textarea', 'maxlength="1000"');
                ?>
                <div class="acoes"><button name="acao" value="responder">Salvar resposta</button></div>
            </form>
            <?php if ($limites): ?><p>Limites do critério: <?= e($item['valor_minimo'] ?? 'sem mínimo') ?> a <?= e($item['valor_maximo'] ?? 'sem máximo') ?>.</p><?php endif; ?>
        <?php elseif ($salva): ?>
            <p>Valor: <?= e($item['tipo'] === 'BOOLEANO' ? ($valor === '1' ? 'Sim' : 'Não') : $valor) ?></p>
            <p>Observação: <?= e($resposta['observacao'] ?: '—') ?></p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php if ($aberta): ?>
<section class="card">
    <h2>Revisão e finalização</h2>
    <?php if ($pendentes): ?>
        <p>Salve os <?= e(count($pendentes)) ?> itens obrigatórios pendentes.</p>
    <?php else: ?>
        <p>Revise as respostas salvas acima. Ao concluir, o lote será marcado como inspecionado.</p>
        <form method="post"><?php csrf(); ?>
            <label class="check"><input type="checkbox" name="conferi" value="1" required> Conferi as respostas salvas.</label>
            <div class="acoes"><button name="acao" value="finalizar">Finalizar inspeção</button></div>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>
<section class="card">
    <h2>Não conformidades</h2>
    <?php tabela(['Ocorrência', 'Situação'], array_map(fn ($item) => [
        linkPara('nao-conformidades', $item['descricao'], ['id' => $item['id']]), e($item['status']),
    ], $ocorrencias)); ?>
    <?= linkPara('nao-conformidades', 'Registrar não conformidade', ['inspecao' => $codigo]) ?>
</section>
