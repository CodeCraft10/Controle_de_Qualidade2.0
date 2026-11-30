<?php
declare(strict_types=1);

final class AuthController
{
    public static function login(stdClass $req): void
    {
        $email = emailValido($req->body->email ?? null);
        $senha = $req->body->senha ?? null;
        if (!is_string($senha) || $senha === '' || mb_strlen($senha) > 72 || str_contains($senha, "\0")) {
            throw new AppError('E-mail ou senha inválidos.', 401);
        }
        $usuarios = executar('SELECT id, nome, email, senha_hash, perfil, ativo FROM usuarios WHERE email = $1', [$email]);
        $usuario = $usuarios[0] ?? null;
        if (!$usuario || !$usuario->ativo || !password_verify($senha, $usuario->senha_hash)) {
            throw new AppError('E-mail ou senha inválidos.', 401);
        }
        unset($usuario->senha_hash, $usuario->ativo);
        json(['token' => emitirToken($usuario), 'usuario' => $usuario]);
    }

    public static function perfil(stdClass $req): void
    {
        json($req->usuario);
    }
}
