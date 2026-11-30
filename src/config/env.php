<?php
declare(strict_types=1);

const RAIZ = __DIR__ . '/../..';

if (is_file(RAIZ . '/.env')) {
    foreach (file(RAIZ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
        if (!preg_match('/^\s*([A-Z_][A-Z0-9_]*)\s*=\s*(.*)$/D', $linha, $partes)) {
            continue;
        }
        if (getenv($partes[1]) === false) {
            $valor = trim($partes[2]);
            if (preg_match('/^(["\x27])(.*)\1$/D', $valor, $aspas)) {
                $valor = $aspas[2];
            } else {
                $valor = trim(explode('#', $valor, 2)[0]);
            }
            putenv($partes[1] . '=' . $valor);
        }
    }
}

function ambiente(string $chave, string $padrao = ''): string
{
    $valor = getenv($chave);
    return $valor === false || $valor === '' ? $padrao : $valor;
}
