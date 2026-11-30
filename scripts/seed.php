<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/http.php';
require_once __DIR__ . '/../src/utils/validacao.php';

try {
    $nome = textoObrigatorio(ambiente('ADMIN_NOME', 'Administrador'), 'nome', 120);
    $email = emailValido(ambiente('ADMIN_EMAIL'));
    $senha = senhaValida(ambiente('ADMIN_PASSWORD'));
    executar(
        "INSERT INTO usuarios (nome, email, senha_hash, perfil)
         VALUES (\$1, \$2, \$3, 'ADMIN') ON CONFLICT (email) DO NOTHING",
        [$nome, $email, password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12])],
    );
    echo "Usuário administrador configurado.\n";
} catch (Throwable $erro) {
    fwrite(STDERR, 'Erro ao configurar administrador: ' . $erro->getMessage() . PHP_EOL);
    exit(1);
}
