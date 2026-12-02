<header class="pagina-titulo">
    <h1><?= e($titulo) ?></h1>
    <?php if ($podeEditar): ?><?= linkPara($pagina, 'Novo cadastro', ['novo' => 1]) ?><?php endif; ?>
</header>
<section class="card">
    <form method="get">
        <input type="hidden" name="pagina" value="<?= e($pagina) ?>">
        <?php campo('busca', 'Buscar', $busca, 'search'); ?>
        <div class="acoes"><button>Buscar</button></div>
    </form>
    <?php tabela(['Registro', 'Informação', 'Situação'], array_map(fn ($item) => [
        linkPara($pagina, $item['nome'] ?? $item['codigo'], ['id' => $item['id']]),
        e($item['email'] ?? $item['tipo'] ?? $item['produto_nome'] ?? $item['codigo'] ?? '—'),
        e($item['ativo'] ? ($item['status'] ?? 'Ativo') : 'Inativo'),
    ], $registros)); ?>
</section>
