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
        $ocorrencia = executar('SELECT inspecao_id FROM nao_conformidades WHERE id = $1', [$id]);
        if (!$ocorrencia) {
            throw new AppError('Não conformidade não encontrada.', 404);
        }
        NaoConformidadesController::obterInspecao($ocorrencia[0]->inspecao_id, $req->usuario);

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
        $limite = (int) ambiente('MAX_FILE_SIZE', '5242880');
        if ($arquivo['size'] > ($limite > 0 ? $limite : 5242880)) {
            throw new AppError('O arquivo excede o tamanho máximo permitido.');
        }

        [$mime, $extensao] = self::detectarImagem(file_get_contents($arquivo['tmp_name'], false, null, 0, 12));
        $nome = bin2hex(random_bytes(16)) . $extensao;
        $pasta = ambiente('UPLOAD_DIR', 'uploads');
        if (!preg_match('~^(?:[/\\\\]|[A-Za-z]:)~', $pasta)) {
            $pasta = RAIZ . '/' . $pasta;
        }
        if (!is_dir($pasta) && !@mkdir($pasta, 0750, true) && !is_dir($pasta)) {
            throw new RuntimeException('Não foi possível criar a pasta de evidências.');
        }
        $caminho = realpath($pasta) . DIRECTORY_SEPARATOR . $nome;
        if (!move_uploaded_file($arquivo['tmp_name'], $caminho)) {
            throw new RuntimeException('Não foi possível salvar a evidência.');
        }

        try {
            $evidencia = executar(
                'INSERT INTO evidencias
                    (nao_conformidade_id, nome_original, nome_arquivo, mime_type, tamanho, caminho, enviado_por)
                 VALUES ($1, $2, $3, $4, $5, $6, $7)
                 RETURNING id, nao_conformidade_id, nome_original, mime_type, tamanho, enviado_por, criado_em',
                [$id, mb_substr(basename(str_replace('\\', '/', $arquivo['name'])), 0, 255),
                    $nome, $mime, $arquivo['size'], $caminho, $req->usuario->id],
            );
        } catch (Throwable $erro) {
            unlink($caminho);
            throw $erro;
        }
        json($evidencia[0], 201);
    }

    public static function baixar(stdClass $req): void
    {
        $id = idValido($req->params->evidenciaId, 'evidencia_id');
        $ocorrencia = idValido($req->params->id, 'nao_conformidade_id');
        $resultado = executar(
            'SELECT e.*, nc.inspecao_id FROM evidencias e
             JOIN nao_conformidades nc ON nc.id = e.nao_conformidade_id
             WHERE e.id = $1 AND e.nao_conformidade_id = $2',
            [$id, $ocorrencia],
        );
        if (!$resultado) {
            throw new AppError('Evidência não encontrada.', 404);
        }
        $evidencia = $resultado[0];
        NaoConformidadesController::obterInspecao($evidencia->inspecao_id, $req->usuario);
        $arquivo = @fopen($evidencia->caminho, 'rb');
        if ($arquivo === false) {
            throw new AppError('Arquivo da evidência não encontrado.', 404);
        }
        $extensao = pathinfo($evidencia->nome_arquivo, PATHINFO_EXTENSION);
        header('Content-Type: ' . $evidencia->mime_type);
        header("Content-Disposition: inline; filename=\"evidencia-{$id}.{$extensao}\"");
        fpassthru($arquivo);
        fclose($arquivo);
    }
}
