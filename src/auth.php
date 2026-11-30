<?php
declare(strict_types=1);

function chaveJwt(): string
{
    $chave = ambiente('JWT_SECRET');
    if (strlen($chave) < 32) {
        throw new RuntimeException('Configure JWT_SECRET com pelo menos 32 caracteres.');
    }
    return $chave;
}

function base64Url(string $valor): string
{
    return rtrim(strtr(base64_encode($valor), '+/', '-_'), '=');
}

function emitirToken(stdClass $usuario): string
{
    $duracao = ambiente('JWT_EXPIRES_IN', '8h');
    if (!preg_match('/^(\d+)\s*(ms|s|m|h|d|w|y)?$/iD', $duracao, $partes)) {
        throw new RuntimeException('JWT_EXPIRES_IN inválido.');
    }
    $unidades = ['ms' => 0.001, 's' => 1, 'm' => 60, 'h' => 3600, 'd' => 86400, 'w' => 604800, 'y' => 31557600];
    $agora = time();
    $cabecalho = base64Url('{"alg":"HS256","typ":"JWT"}');
    $dados = base64Url(json_encode([
        'perfil' => $usuario->perfil,
        'sub' => (string) $usuario->id,
        'iat' => $agora,
        'exp' => $agora + (int) ($partes[1] * $unidades[strtolower($partes[2] ?? 'ms')]),
    ], JSON_THROW_ON_ERROR));
    $conteudo = $cabecalho . '.' . $dados;
    return $conteudo . '.' . base64Url(hash_hmac('sha256', $conteudo, chaveJwt(), true));
}

function autenticar(): stdClass
{
    $cabecalho = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!str_starts_with($cabecalho, 'Bearer ')) {
        throw new AppError('Token de autenticação não informado.', 401);
    }
    $chave = chaveJwt();
    $partes = explode('.', substr($cabecalho, 7));
    if (count($partes) !== 3) {
        throw new AppError('Token inválido ou expirado.', 401);
    }
    [$cabecalho, $dados, $assinatura] = $partes;
    $esperada = base64Url(hash_hmac('sha256', $cabecalho . '.' . $dados, $chave, true));
    if (!hash_equals($esperada, $assinatura)) {
        throw new AppError('Token inválido ou expirado.', 401);
    }
    $algoritmo = json_decode(base64_decode(strtr($cabecalho, '-_', '+/'), true) ?: '');
    $claims = json_decode(base64_decode(strtr($dados, '-_', '+/'), true) ?: '');
    if (($algoritmo->alg ?? null) !== 'HS256' || !is_int($claims->exp ?? null)
        || $claims->exp <= time() || !is_string($claims->sub ?? null)
        || !ctype_digit($claims->sub) || (float) $claims->sub > 2147483647) {
        throw new AppError('Token inválido ou expirado.', 401);
    }
    $usuario = executar(
        'SELECT id, nome, email, perfil FROM usuarios WHERE id = $1 AND ativo = TRUE',
        [(int) $claims->sub],
    );
    if (!$usuario) {
        throw new AppError('Usuário não encontrado ou inativo.', 401);
    }
    return $usuario[0];
}
