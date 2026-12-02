<?php
declare(strict_types=1);

function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $pagina, array $parametros = []): string
{
    return '?' . http_build_query(['pagina' => $pagina] + $parametros);
}

function ir(string $pagina, array $parametros = []): never
{
    header('Location: ' . url($pagina, $parametros), true, 303);
    exit;
}

function gestor(): bool
{
    return in_array($_SESSION['usuario']['perfil'] ?? '', ['ADMIN', 'GESTOR'], true);
}

function admin(): bool
{
    return ($_SESSION['usuario']['perfil'] ?? '') === 'ADMIN';
}

function csrf(): void
{
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function campo(string $nome, string $rotulo, mixed $valor = '', string $tipo = 'text', string $atributos = ''): void
{
    ?>
    <label><?= e($rotulo) ?>
        <?php if ($tipo === 'textarea'): ?>
            <textarea name="<?= e($nome) ?>" <?= $atributos ?>><?= e($valor) ?></textarea>
        <?php else: ?>
            <input name="<?= e($nome) ?>" type="<?= e($tipo) ?>" value="<?= e($valor) ?>" <?= $atributos ?>>
        <?php endif; ?>
    </label>
    <?php
}

function selecionar(string $nome, string $rotulo, array $opcoes, mixed $selecionado = '', bool $obrigatorio = false, string $vazio = 'Selecione'): void
{
    ?>
    <label><?= e($rotulo) ?>
        <select name="<?= e($nome) ?>" <?= $obrigatorio ? 'required' : '' ?>>
            <option value=""><?= e($vazio) ?></option>
            <?php foreach ($opcoes as $valor => $texto): ?>
                <option value="<?= e($valor) ?>" <?= (string) $selecionado === (string) $valor ? 'selected' : '' ?>><?= e($texto) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php
}

function opcoes(array $registros, string $campo = 'nome'): array
{
    return array_column($registros, $campo, 'id');
}

function tabela(array $colunas, array $linhas): void
{
    if (!$linhas) {
        echo '<p class="vazio">Nenhum registro encontrado.</p>';
        return;
    }
    ?>
    <div class="tabela" tabindex="0" role="region" aria-label="Registros">
        <table><thead><tr><?php foreach ($colunas as $coluna): ?><th scope="col"><?= e($coluna) ?></th><?php endforeach; ?></tr></thead>
        <tbody><?php foreach ($linhas as $linha): ?><tr><?php foreach ($linha as $celula): ?><td><?= $celula ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
    </div>
    <?php
}

function linkPara(string $pagina, string $texto, array $parametros = []): string
{
    return '<a href="' . e(url($pagina, $parametros)) . '">' . e($texto) . '</a>';
}

function filtros(array $nomes): array
{
    return array_filter(array_intersect_key($_GET, array_flip($nomes)), fn ($valor) => is_string($valor) && $valor !== '');
}

function consultar(string $rota, array $filtros = []): array
{
    return api($rota . ($filtros ? '?' . http_build_query($filtros) : ''));
}

function id(mixed $valor): int
{
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($numero === false) {
        throw new RuntimeException('Registro inválido.', 400);
    }
    return $numero;
}

function dataTela(?string $valor): string
{
    if (!$valor) {
        return '—';
    }
    return (new DateTimeImmutable($valor))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i');
}

function validarPeriodo(array $filtros): void
{
    foreach (['de', 'ate'] as $chave) {
        if (!isset($filtros[$chave])) {
            continue;
        }
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $filtros[$chave]);
        if (!$data || $data->format('Y-m-d') !== $filtros[$chave]) {
            throw new RuntimeException('Informe uma data válida.', 400);
        }
    }
    if (isset($filtros['de'], $filtros['ate']) && $filtros['de'] > $filtros['ate']) {
        throw new RuntimeException('A data inicial deve ser anterior ou igual à data final.', 400);
    }
}

function camposPeriodo(array $filtros): void
{
    campo('de', 'Data inicial', $filtros['de'] ?? '', 'date');
    campo('ate', 'Data final', $filtros['ate'] ?? '', 'date');
}
