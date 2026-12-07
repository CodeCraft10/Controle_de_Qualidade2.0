<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/http.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/utils/validacao.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/services/storage.php';

foreach (glob(__DIR__ . '/../src/controllers/*.php') as $arquivo) {
    require_once $arquivo;
}

header('Access-Control-Allow-Origin: *');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, HEAD, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    semConteudo();
    return;
}

try {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $caminho = rtrim(parse_url($uri, PHP_URL_PATH) ?? '/', '/');
    $metodoRota = $metodo === 'HEAD' ? 'GET' : $metodo;
    if ($metodoRota === 'GET' && $caminho === '/api/saude') {
        json(['status' => 'ok']);
        return;
    }
    if ($caminho === '/api/saude/banco') {
        header('Cache-Control: no-store');
        if ($metodoRota !== 'GET') {
            header('Allow: GET, HEAD, OPTIONS');
            json(['mensagem' => 'Método não permitido.'], 405);
            return;
        }
        $chave = ambiente('HEALTH_CHECK_TOKEN');
        if (!preg_match('/\A[a-f0-9]{64}\z/', $chave)) {
            json(['mensagem' => 'Rota não encontrada.'], 404);
            return;
        }
        $cabecalho = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!hash_equals('Bearer ' . $chave, $cabecalho)) {
            header('WWW-Authenticate: Bearer');
            json(['mensagem' => 'Acesso não autorizado.'], 401);
            return;
        }
        try {
            $disponivel = verificarBanco();
        } catch (PDOException | ConfiguracaoBancoException) {
            error_log('[saude-banco] Falha na conexão ou configuração PostgreSQL.');
            $disponivel = false;
        } catch (Throwable) {
            error_log('[saude-banco] Erro interno no diagnóstico.');
            json(['mensagem' => 'Erro interno do servidor.'], 500);
            return;
        }
        json([
            'status' => $disponivel ? 'ok' : 'erro',
            'banco' => $disponivel ? 'disponivel' : 'indisponivel',
        ], $disponivel ? 200 : 503);
        return;
    }
    $rotas = require __DIR__ . '/../src/rotas.php';
    foreach ($rotas as [$verbo, $rota, $acao, $perfis]) {
        if ($metodoRota !== $verbo || !preg_match('~^/api' . $rota . '$~iD', $caminho, $partes)) {
            continue;
        }
        $body = lerCorpo();
        $usuario = $perfis === null ? null : autenticar();
        if ($perfis && !in_array($usuario->perfil, $perfis, true)) {
            throw new AppError('Você não tem permissão para acessar este recurso.', 403);
        }
        $acao((object) [
            'params' => (object) array_map('rawurldecode', array_filter($partes, 'is_string', ARRAY_FILTER_USE_KEY)),
            'query' => (object) array_filter($_GET, 'is_string'),
            'body' => $body,
            'usuario' => $usuario,
        ]);
        return;
    }
    throw new AppError("Rota não encontrada: {$metodo} {$uri}", 404);
} catch (Throwable $erro) {
    tratarErro($erro);
}
