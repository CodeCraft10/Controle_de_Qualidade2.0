<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/env.php';

$port = filter_var(ambiente('PORT', '3000'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);
if ($port === false) {
    fwrite(STDERR, "PORT inválida.\n");
    exit(1);
}

$limite = filter_var(ambiente('MAX_FILE_SIZE', '5242880'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => PHP_INT_MAX - 1048576],
]) ?: 5242880;
$comando = [
    escapeshellarg(PHP_BINARY),
    '-d', 'display_errors=0',
    '-d', 'upload_max_filesize=' . $limite,
    '-d', 'post_max_size=' . ($limite + 1048576),
    '-S', '127.0.0.1:' . $port,
    '-t', escapeshellarg(RAIZ . '/public'),
    escapeshellarg(RAIZ . '/public/index.php'),
];

passthru(implode(' ', $comando), $status);
exit($status);
