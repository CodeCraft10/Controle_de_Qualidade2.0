<?php if ($registro): ?>
<header class="pagina-titulo">
    <h1>Não conformidade #<?= e($codigo) ?></h1>
    <?= linkPara('inspecoes', 'Voltar à inspeção', ['id' => $registro['inspecao_id']]) ?>
</header>
<section class="card">
    <h2>Ocorrência</h2>
    <p><?= e($registro['descricao']) ?></p>
    <p><?= e($severidades[$registro['severidade']]) ?> · <?= e($situacoes[$registro['status']]) ?></p>
    <?php if (gestor()): ?>
    <form method="post">
        <?php csrf(); selecionar('status', 'Situação', $situacoes, $registro['status'], true); ?>
        <div class="acoes"><button name="acao" value="situacao">Atualizar situação</button></div>
    </form>
    <?php endif; ?>
</section>
<section class="card">
    <h2>Evidências</h2>
    <form method="post" enctype="multipart/form-data">
        <?php csrf(); campo('arquivo', 'Foto', '', 'file', 'required accept="image/jpeg,image/png,image/webp"'); ?>
        <div class="acoes"><button name="acao" value="foto">Enviar foto</button></div>
    </form>
    <div class="grade">
        <?php foreach ($registro['evidencias'] as $foto): ?>
            <?php $parametros = ['id' => $codigo, 'foto' => $foto['id']]; ?>
            <article class="foto">
                <h3><?= e($foto['nome_original']) ?></h3>
                <img src="<?= e(url('nao-conformidades', $parametros)) ?>" alt="<?= e('Evidência: ' . $foto['nome_original']) ?>" loading="lazy">
                <div class="acoes">
                    <?= linkPara('nao-conformidades', 'Abrir foto', $parametros) ?>
                    <?= linkPara('nao-conformidades', 'Baixar foto', $parametros + ['baixar' => 1]) ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (!$registro['evidencias']): ?><p>Nenhuma foto anexada.</p><?php endif; ?>
</section>
<?php elseif ($inspecao): ?>
<header class="pagina-titulo">
    <h1>Registrar não conformidade</h1>
    <?= linkPara('inspecoes', 'Voltar à inspeção', ['id' => $inspecaoId]) ?>
</header>
<form method="post" class="card">
    <?php csrf(); ?>
    <div class="grade">
        <?php
        $respostas = array_filter($inspecao['respostas'], fn ($item) => $item['id'] && !$item['conforme']);
        selecionar('resposta_id', 'Resposta relacionada', opcoes($respostas, 'criterio_nome'), $_POST['resposta_id'] ?? '', false, 'Sem vínculo específico');
        selecionar('severidade', 'Severidade', $severidades, $_POST['severidade'] ?? '', true);
        campo('descricao', 'Descrição', $_POST['descricao'] ?? '', 'textarea', 'required maxlength="2000"');
        ?>
    </div>
    <div class="acoes"><button name="acao" value="criar">Registrar ocorrência</button></div>
</form>
<?php else: ?>
<header class="pagina-titulo"><h1>Não conformidades</h1><?= linkPara('inspecoes', 'Ver inspeções') ?></header>
<section class="card">
    <form method="get">
        <input type="hidden" name="pagina" value="nao-conformidades">
        <div class="grade">
            <?php campo('busca', 'Buscar', $filtros['busca'] ?? '', 'search'); selecionar('status', 'Situação', $situacoes, $filtros['status'] ?? '', false, 'Todas'); ?>
        </div>
        <div class="acoes"><button>Filtrar</button></div>
    </form>
    <?php tabela(['Descrição', 'Inspeção', 'Severidade', 'Situação', 'Fotos'], array_map(fn ($item) => [
        linkPara('nao-conformidades', $item['descricao'], ['id' => $item['id']]),
        linkPara('inspecoes', '#' . $item['inspecao_id'], ['id' => $item['inspecao_id']]),
        e($severidades[$item['severidade']]), e($situacoes[$item['status']]), e($item['total_evidencias']),
    ], $lista)); ?>
</section>
<?php endif; ?>
