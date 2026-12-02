<?php
declare(strict_types=1);

function relatorio(bool $painel): void
{
    $filtros = filtros(['de', 'ate']);
    validarPeriodo($filtros);
    if ($painel) {
        $indicadores = consultar('/relatorios/indicadores', $filtros);
        $series = consultar('/relatorios/dashboard', $filtros);
    } else {
        $registros = consultar('/relatorios/inspecoes', $filtros);
        if (($_GET['formato'] ?? '') === 'csv') {
            exportarRelatorio($registros);
        }
    }
    require __DIR__ . '/../views/relatorio.php';
}

function exportarRelatorio(array $registros): never
{
    if (!$registros) {
        throw new RuntimeException('Não há registros no período informado.', 404);
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio-inspecoes.csv"');
    $saida = fopen('php://output', 'wb');
    fwrite($saida, "\xef\xbb\xbf");
    $colunas = array_keys($registros[0]);
    fputcsv($saida, $colunas, ';', '"', '');
    foreach ($registros as $registro) {
        $linha = [];
        foreach ($colunas as $coluna) {
            $texto = (string) ($registro[$coluna] ?? '');
            if (preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\r\n\t]/u', $texto)) {
                $texto = "'" . $texto;
            }
            $linha[] = $texto;
        }
        fputcsv($saida, $linha, ';', '"', '');
    }
    fclose($saida);
    exit;
}
