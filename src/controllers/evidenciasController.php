<?php
declare(strict_types=1);

final class EvidenciasController
{
    private static function detectarImagem(string $inicio): array
    {
        return match (true) {
            str_starts_with($inicio, "\xff\xd8\xff") => ['image/jpeg', '.jpg'],
            str_starts_with($inicio, "\x89PNG\r\n\x1a\n") => ['image/png', '.png'],
            str_starts_with($inicio, 'RIFF') && substr($inicio, 8, 4) === 'WEBP' => ['image/webp', '.webp'],
            default => throw new AppError('Envie uma imagem válida nos formatos JPEG, PNG ou WebP.'),
        };
    }

    public static function enviar(stdClass $req): void
    {
        $id = idValido($req->params->id);

        $ocorrencia = executar(
            'SELECT inspecao_id FROM nao_conformidades WHERE id = $1',
            [$id]
        );

        if (!$ocorrencia) {
            throw new AppError('Não conformidade não encontrada.', 404);
        }

        NaoConformidadesController::obterInspecao(
            $ocorrencia[0]->inspecao_id,
            $req->usuario
        );

        $arquivo = $_FILES['arquivo'] ?? null;
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;

        if (in_array($erro, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new AppError('O arquivo excede o tamanho máximo permitido.');
        }

        if ($erro === UPLOAD_ERR_NO_FILE || ($arquivo['size'] ?? 0) === 0) {
            throw new AppError('O arquivo da evidência é obrigatório.');
        }

        if ($erro !== UPLOAD_ERR_OK || count($_FILES) !== 1) {
            throw new AppError('Não foi possível receber o arquivo enviado.');
        }

        if (
            !is_string($arquivo['tmp_name'] ?? null)
            || !is_uploaded_file($arquivo['tmp_name'])
        ) {
            throw new AppError('Arquivo enviado inválido.');
        }

        $tamanho = filesize($arquivo['tmp_name']);

        if ($tamanho === false || $tamanho <= 0) {
            throw new AppError('Não foi possível verificar o arquivo.');
        }

        $limite = (int) ambiente('MAX_FILE_SIZE', '5242880');
        $limite = min($limite > 0 ? $limite : 5242880, 5242880);

        if ($tamanho > $limite) {
            throw new AppError('O arquivo excede o tamanho máximo permitido.');
        }

        $inicio = file_get_contents(
            $arquivo['tmp_name'],
            false,
            null,
            0,
            12
        );

        if ($inicio === false) {
            throw new AppError('Não foi possível ler o arquivo enviado.');
        }

        [$mime, $extensao] = self::detectarImagem($inicio);

        $nome = bin2hex(random_bytes(16)) . $extensao;
        $caminho = "nao-conformidades/{$id}/{$nome}";

        $nomeOriginal = mb_substr(
            basename(str_replace('\\', '/', $arquivo['name'])),
            0,
            255
        );

        try {
            storageEnviar($caminho, $arquivo['tmp_name'], $mime);
        } catch (Throwable $erro) {
            error_log('Envio de evidência não confirmado: ' . $caminho);
            throw $erro;
        }

        try {
            $evidencia = executar(
                'INSERT INTO evidencias
                    (nao_conformidade_id, nome_original, nome_arquivo, mime_type, tamanho, caminho, enviado_por)
                 VALUES ($1, $2, $3, $4, $5, $6, $7)
                 RETURNING id, nao_conformidade_id, nome_original, mime_type, tamanho, enviado_por, criado_em',
                [
                    $id,
                    $nomeOriginal,
                    $nome,
                    $mime,
                    $tamanho,
                    $caminho,
                    $req->usuario->id,
                ]
            );
        } catch (Throwable $erro) {
            $rejeicaoConfirmada = $erro instanceof PDOException
                && in_array(
                    (string) $erro->getCode(),
                    ['23502', '23503', '23505', '23514', '22001'],
                    true
                );

            if ($rejeicaoConfirmada) {
                try {
                    $registro = executar(
                        'SELECT id FROM evidencias
                         WHERE nome_arquivo = $1 AND caminho = $2',
                        [$nome, $caminho]
                    );

                    if (!$registro) {
                        storageExcluir($caminho);
                    }
                } catch (Throwable $erroLimpeza) {
                    error_log(
                        'Limpeza de evidência não confirmada: ' . $caminho
                    );
                }
            } else {
                error_log(
                    'Resultado da gravação não confirmado: ' . $caminho
                );
            }

            throw $erro;
        }

        json($evidencia[0], 201);
    }

    public static function baixar(stdClass $req): void
    {
        $id = idValido(
            $req->params->evidenciaId,
            'evidencia_id'
        );

        $ocorrencia = idValido(
            $req->params->id,
            'nao_conformidade_id'
        );

        $resultado = executar(
            'SELECT e.*, nc.inspecao_id FROM evidencias e
             JOIN nao_conformidades nc ON nc.id = e.nao_conformidade_id
             WHERE e.id = $1 AND e.nao_conformidade_id = $2',
            [$id, $ocorrencia]
        );

        if (!$resultado) {
            throw new AppError('Evidência não encontrada.', 404);
        }

        $evidencia = $resultado[0];

        NaoConformidadesController::obterInspecao(
            $evidencia->inspecao_id,
            $req->usuario
        );

        $caminhoEsperado = "nao-conformidades/{$ocorrencia}/"
            . $evidencia->nome_arquivo;

        if ($evidencia->caminho !== $caminhoEsperado) {
            throw new AppError('Caminho da evidência inválido.', 500);
        }

        $arquivo = storageBaixar($evidencia->caminho);
        $dados = $arquivo['corpo'];

        $mimeRemoto = strtolower(
            trim(explode(';', (string) $arquivo['mime'])[0])
        );

        if (
            !in_array(
                $evidencia->mime_type,
                ['image/jpeg', 'image/png', 'image/webp'],
                true
            )
            || $mimeRemoto !== $evidencia->mime_type
            || strlen($dados) !== (int) $evidencia->tamanho
        ) {
            throw new AppError(
                'Não foi possível verificar a integridade da evidência.',
                500
            );
        }

        $extensao = match ($evidencia->mime_type) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };

        header('Content-Type: ' . $evidencia->mime_type);
        header('Content-Length: ' . strlen($dados));
        header('Cache-Control: private, no-store');
        header("Content-Disposition: inline; filename=\"evidencia-{$id}.{$extensao}\"");

        echo $dados;
    }
}
