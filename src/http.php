<?php
declare(strict_types=1);

class AppError extends RuntimeException
{
    public function __construct(string $mensagem, int $status = 400)
    {
        parent::__construct($mensagem, $status);
    }
}

function json(mixed $dados, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function semConteudo(): void
{
    http_response_code(204);
}

function lerCorpo(): stdClass
{
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        return new stdClass();
    }
    $texto = file_get_contents('php://input', false, null, 0, 1048577);
    if (strlen($texto) > 1048576) {
        throw new AppError('O corpo da requisição excede o tamanho máximo permitido.', 413);
    }
    if ($texto === '') {
        return new stdClass();
    }
    try {
        $dados = json_decode($texto, false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new AppError('JSON inválido.');
    }
    if (!$dados instanceof stdClass) {
        throw new AppError('O corpo da requisição deve ser um objeto JSON.');
    }
    return $dados;
}

function tratarErro(Throwable $erro): void
{
    if ($erro instanceof AppError) {
        json(['mensagem' => $erro->getMessage()], $erro->getCode());
        return;
    }
    if ($erro instanceof PDOException) {
        $mensagem = match ((string) $erro->getCode()) {
            '23505' => 'Já existe um registro com esses dados.',
            '23503' => 'A operação viola um relacionamento existente.',
            '22P02', '22007', '22008', '22003' => 'Um dos valores informados é inválido.',
            default => null,
        };
        if ($mensagem !== null) {
            json(['mensagem' => $mensagem], str_starts_with((string) $erro->getCode(), '23') ? 409 : 400);
            return;
        }
    }
    error_log((string) $erro);
    json(['mensagem' => 'Erro interno do servidor.'], 500);
}
