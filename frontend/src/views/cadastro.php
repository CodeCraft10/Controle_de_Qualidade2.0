<header class="pagina-titulo">
    <h1><?= e($novo ? 'Novo cadastro' : ($registro['nome'] ?? $registro['codigo'])) ?></h1>
    <?= linkPara($pagina, 'Voltar à lista') ?>
</header>
<?php if ($registro): ?>
<section class="card">
    <h2>Dados do cadastro</h2>
    <dl class="grade">
        <?php foreach ($campos as [$chave, $rotulo]): ?>
            <?php if ($chave !== 'senha'): ?>
                <div><dt><?= e($rotulo) ?></dt><dd><?= e(($chave === 'produto_id' ? $registro['produto_nome'] : $registro[$chave]) ?? '—') ?></dd></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </dl>
    <p><?= e($registro['ativo'] ? ($registro['status'] ?? 'Ativo') : 'Inativo') ?></p>
    <?php if (isset($registro['itens'])): ?>
        <h3>Itens do checklist</h3>
        <?php tabela(['Ordem', 'Critério', 'Obrigatório'], array_map(fn ($item) => [
            e($item['ordem']), e($item['nome']), $item['obrigatorio'] ? 'Sim' : 'Não',
        ], $registro['itens'])); ?>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($podeEditar && ($novo || $registro['ativo'])): ?>
<form class="card" method="post">
    <h2><?= $novo ? 'Preencha os dados' : 'Editar cadastro' ?></h2>
    <?php csrf(); ?>
    <div class="grade">
        <?php foreach ($campos as $campo): ?>
            <?php
            [$chave, $rotulo, $tipo] = $campo;
            $valor = $chave === 'senha' ? '' : ($_POST[$chave] ?? $registro[$chave] ?? '');
            $atributos = $campo[3] ?? '';
            if ($chave === 'produto_id') {
                selecionar($chave, $rotulo, $produtos, $valor, true);
            } elseif ($chave === 'tipo') {
                selecionar($chave, $rotulo, ['BOOLEANO' => 'Sim ou não', 'NUMERICO' => 'Numérico', 'TEXTO' => 'Texto'], $valor, true);
            } else {
                campo($chave, $rotulo, $valor, $tipo, $atributos . ($novo && $chave === 'senha' ? ' required' : ''));
            }
            ?>
        <?php endforeach; ?>
    </div>
    <?php if ($novo && $pagina === 'checklists') require __DIR__ . '/itens.php'; ?>
    <div class="acoes"><button>Salvar cadastro</button></div>
</form>
<?php if (!$novo && $pagina === 'checklists'): ?>
<form method="post" class="card">
    <h2>Editar itens</h2>
    <p>Disponível antes do primeiro uso do checklist.</p>
    <?php csrf(); require __DIR__ . '/itens.php'; ?>
    <button name="acao" value="itens">Salvar itens</button>
</form>
<?php endif; ?>
<?php if (!$novo): ?>
<form class="card" method="post">
    <?php csrf(); ?>
    <label class="check"><input type="checkbox" required> Confirmo a desativação.</label>
    <div class="acoes"><button class="secundario" name="acao" value="desativar">Desativar cadastro</button></div>
</form>
<?php endif; ?>
<?php endif; ?>
