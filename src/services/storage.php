<?php
declare(strict_types=1);

function storageRequisicao(
    string $metodo,
    string $rota,
    array $cabecalhos = [],
    ?string $corpo = null,
    int $limiteResposta = 65536
): array {
    $url = rtrim(ambiente('SUPABASE_URL'), '/');
    $chave = ambiente('SUPABASE_STORAGE_KEY');

    if (
        !preg_match('~\Ahttps://[a-z0-9]+\.supabase\.co\z~', $url)
        || !preg_match('/\Asb_secret_[A-Za-z0-9_-]+\z/', $chave)
    ) {
        throw new AppError('Armazenamento não configurado corretamente.', 500);
    }

    if (!function_exists('curl_init')) {
        throw new AppError('Serviço de armazenamento indisponível.', 500);
    }

    $curl = curl_init($url . '/storage/v1' . $rota);

    if ($curl === false) {
        throw new AppError('Não foi possível iniciar o armazenamento.', 500);
    }

    $resposta = '';

    try {
        $configurado = curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_HTTPHEADER => array_merge(
                ['apikey: ' . $chave],
                $cabecalhos
            ),
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_WRITEFUNCTION => static function (
                $curl,
                string $dados
            ) use (&$resposta, $limiteResposta): int {
                if (strlen($resposta) + strlen($dados) > $limiteResposta) {
                    return 0;
                }

                $resposta .= $dados;
                return strlen($dados);
            },
        ]);

        if (!$configurado) {
            throw new AppError('Falha na configuração do armazenamento.', 500);
        }

        if (
            $corpo !== null
            && !curl_setopt($curl, CURLOPT_POSTFIELDS, $corpo)
        ) {
            throw new AppError('Falha na preparação do arquivo.', 500);
        }

        if (curl_exec($curl) === false) {
            error_log('Falha no Storage. cURL: ' . curl_errno($curl));

            throw new AppError(
                'Serviço de armazenamento temporariamente indisponível.',
                503
            );
        }

        return [
            'status' => (int) curl_getinfo($curl, CURLINFO_HTTP_CODE),
            'mime' => curl_getinfo($curl, CURLINFO_CONTENT_TYPE),
            'corpo' => $resposta,
        ];
    } finally {
        curl_close($curl);
    }
}

function storageBucket(): string
{
    $bucket = ambiente('SUPABASE_STORAGE_BUCKET', 'evidencias');

    if (!preg_match('/\A[a-z0-9_-]+\z/', $bucket)) {
        throw new AppError('Bucket de armazenamento inválido.', 500);
    }

    return $bucket;
}

function storageCaminho(string $caminho): string
{
    if (!preg_match(
        '~\Anao-conformidades/[1-9][0-9]*/[a-f0-9]{32}\.(jpg|png|webp)\z~',
        $caminho
    )) {
        throw new AppError('Caminho de evidência inválido.', 500);
    }

    return $caminho;
}

function storageVerificarResposta(
    array $resposta,
    bool $download = false
): void {
    $status = $resposta['status'];

    if ($status >= 200 && $status < 300) {
        return;
    }

    $dados = json_decode($resposta['corpo'], true);
    $codigo = is_array($dados) ? ($dados['code'] ?? null) : null;

    if (
        $download
        && (
            ($status === 404 && ($codigo === 'NoSuchKey' || $codigo === null))
            || ($status === 400 && $codigo === 'NoSuchKey')
        )
    ) {
        throw new AppError('Arquivo da evidência não encontrado.', 404);
    }

    error_log('Falha no Storage. HTTP: ' . $status);

    if ($status === 429 || $status >= 500) {
        throw new AppError(
            'Serviço de armazenamento temporariamente indisponível.',
            503
        );
    }

    throw new AppError('Não foi possível acessar o armazenamento.', 500);
}

function storageEnviar(
    string $caminho,
    string $arquivo,
    string $mime
): void {
    $bucket = storageBucket();
    $caminho = storageCaminho($caminho);

    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new AppError('Formato de imagem inválido.');
    }

    $dados = @file_get_contents($arquivo, false, null, 0, 5242881);

    if ($dados === false || $dados === '') {
        throw new AppError('Não foi possível ler a evidência.');
    }

    if (strlen($dados) > 5242880) {
        throw new AppError('O arquivo excede o tamanho máximo permitido.');
    }

    $resposta = storageRequisicao(
        'POST',
        "/object/{$bucket}/{$caminho}",
        [
            'Content-Type: ' . $mime,
            'x-upsert: false',
        ],
        $dados
    );

    storageVerificarResposta($resposta);
}

function storageBaixar(string $caminho): array
{
    $bucket = storageBucket();
    $caminho = storageCaminho($caminho);

    $resposta = storageRequisicao(
        'GET',
        "/object/authenticated/{$bucket}/{$caminho}",
        [],
        null,
        5242880
    );

    storageVerificarResposta($resposta, true);

    return $resposta;
}

function storageExcluir(string $caminho): void
{
    $bucket = storageBucket();
    $caminho = storageCaminho($caminho);

    $resposta = storageRequisicao(
        'DELETE',
        "/object/{$bucket}",
        ['Content-Type: application/json'],
        json_encode(['prefixes' => [$caminho]], JSON_THROW_ON_ERROR)
    );

    storageVerificarResposta($resposta);

    $objetos = json_decode($resposta['corpo'], true);

    if (is_array($objetos) && array_is_list($objetos)) {
        foreach ($objetos as $objeto) {
            if (
                is_array($objeto)
                && ($objeto['name'] ?? null) === $caminho
            ) {
                return;
            }
        }
    }

    throw new AppError('Exclusão da evidência não confirmada.', 500);
}
