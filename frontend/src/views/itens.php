<?php
$itensAtuais = array_column($registro['itens'] ?? [], 'obrigatorio', 'criterio_id');
$criterios = array_intersect_key($criterios, $itensAtuais) + $criterios;
?>
<fieldset>
    <legend>Itens do checklist</legend>
    <p>Marque os critérios que farão parte do checklist e indique quais serão obrigatórios.</p>
    <?php if (!$criterios): ?><p>Cadastre um critério ativo primeiro.</p><?php endif; ?>
    <?php foreach ($criterios as $chave => $nome): ?>
        <div class="acoes">
            <label class="check"><input type="checkbox" name="criterios[]" value="<?= e($chave) ?>" <?= array_key_exists($chave, $itensAtuais) ? 'checked' : '' ?>> <?= e($nome) ?></label>
            <label class="check"><input type="checkbox" name="obrigatorios[<?= e($chave) ?>]" <?= ($itensAtuais[$chave] ?? true) ? 'checked' : '' ?>> Obrigatório</label>
        </div>
    <?php endforeach; ?>
</fieldset>
