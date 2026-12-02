<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/api.php';
require_once __DIR__ . '/../src/views/componentes.php';

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$pagina = is_string($_GET['pagina'] ?? null) ? $_GET['pagina'] : (gestor() ? 'painel' : 'inspecoes');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$erro = '';
$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);
$menu = [];
$rotas = require __DIR__ . '/../src/rotas.php';
$titulo = 'Controle de Qualidade';

ob_start();
try {
    if ($post && !hash_equals($_SESSION['csrf'], is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '')) {
        throw new RuntimeException('O formulário expirou. Atualize a página e tente de novo.', 403);
    }
    if ($post && $pagina === 'sair') {
        $_SESSION = [];
        session_regenerate_id(true);
        ir('login');
    }
    if ($post && $pagina === 'login' && !isset($_SESSION['usuario'])) {
        $sessao = api('/auth/login', 'POST', ['email' => $_POST['email'] ?? '', 'senha' => $_POST['senha'] ?? '']);
        session_regenerate_id(true);
        $_SESSION = $sessao + ['csrf' => bin2hex(random_bytes(32))];
        ir(gestor() ? 'painel' : 'inspecoes');
    }
    if (isset($_SESSION['usuario'])) {
        $menu = array_map(fn ($rota) => $rota[0], array_filter($rotas, fn ($rota) => !$rota[2] || gestor()));
        if ($pagina === 'login') {
            ir(gestor() ? 'painel' : 'inspecoes');
        }
        if (!isset($rotas[$pagina])) {
            throw new RuntimeException('Página não encontrada.', 404);
        }
        [$titulo, $acao, $restrita] = $rotas[$pagina];
        if ($restrita && !gestor()) {
            throw new RuntimeException('Seu perfil não tem acesso a esta página.', 403);
        }
        $acao($post);
    }
} catch (Throwable $falha) {
    ob_clean();
    $status = $falha->getCode();
    http_response_code(is_int($status) && $status >= 400 && $status <= 599 ? $status : 500);
    $erro = $falha instanceof RuntimeException ? $falha->getMessage() : 'Não foi possível carregar a página.';
    if (!($falha instanceof RuntimeException)) {
        error_log((string) $falha);
    }
    if (isset($acao) && isset($_SESSION['usuario']) && $post && $status !== 403) {
        try {
            $acao(false);
        } catch (Throwable) {
            ob_clean();
        }
    }
}
$conteudo = ob_get_clean();
require __DIR__ . '/../src/views/layout.php';
