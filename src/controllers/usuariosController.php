<?php
declare(strict_types=1);

final class UsuariosController
{
    private const PERFIS = ['ADMIN', 'GESTOR', 'INSPETOR'];
    private const CAMPOS_PUBLICOS = 'id, nome, email, perfil, ativo, criado_em, atualizado_em';

    public static function listar(stdClass $req): void
    {
        $parametros = [];
        $filtro = '';
        if ($req->query->perfil ?? null) {
            $parametros[] = valorPermitido(($req->query->perfil ?? null), self::PERFIS, 'perfil');
            $filtro = " WHERE perfil = \$" . (count($parametros));
        }
        $resultado = executar("SELECT " . (self::CAMPOS_PUBLICOS) . " FROM usuarios" . ($filtro) . " ORDER BY nome", $parametros);
        json($resultado);
    }

    public static function buscar(stdClass $req): void
    {
        $resultado = executar("SELECT " . (self::CAMPOS_PUBLICOS) . " FROM usuarios WHERE id = \$1", [idValido($req->params->id)]);
        if (!$resultado) {
            throw new AppError('Usuário não encontrado.', 404);
        }
        json($resultado[0]);
    }

    public static function criar(stdClass $req): void
    {
        $nome = textoObrigatorio(($req->body->nome ?? null), 'nome', 120);
        $email = emailValido($req->body->email ?? null);
        $senha = senhaValida($req->body->senha ?? null);
        $perfil = valorPermitido(($req->body->perfil ?? null), self::PERFIS, 'perfil');
        $senhaHash = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);

        $resultado = executar(
            "INSERT INTO usuarios (nome, email, senha_hash, perfil)
              VALUES (\$1, \$2, \$3, \$4) RETURNING " . (self::CAMPOS_PUBLICOS),
            [$nome, $email, $senhaHash, $perfil],
        );
        json($resultado[0], 201);
    }

    public static function atualizar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $atual = executar('SELECT * FROM usuarios WHERE id = $1', [$id]);
        if (!$atual) {
            throw new AppError('Usuário não encontrado.', 404);
        }

        $nome = !property_exists($req->body, 'nome') ? $atual[0]->nome : textoObrigatorio(($req->body->nome ?? null), 'nome', 120);
        $email = !property_exists($req->body, 'email') ? $atual[0]->email : emailValido($req->body->email ?? null);
        $perfil = !property_exists($req->body, 'perfil') ? $atual[0]->perfil : valorPermitido(($req->body->perfil ?? null), self::PERFIS, 'perfil');
        $ativo = !property_exists($req->body, 'ativo') ? $atual[0]->ativo : booleanoValido(($req->body->ativo ?? null), 'ativo');
        $senhaHash = !property_exists($req->body, 'senha') ? $atual[0]->senha_hash : password_hash(senhaValida($req->body->senha ?? null), PASSWORD_BCRYPT, ['cost' => 12]);

        $resultado = executar(
            "UPDATE usuarios SET nome = \$1, email = \$2, perfil = \$3, ativo = \$4, senha_hash = \$5,
                  atualizado_em = CURRENT_TIMESTAMP WHERE id = \$6 RETURNING " . (self::CAMPOS_PUBLICOS),
            [$nome, $email, $perfil, $ativo, $senhaHash, $id],
        );
        json($resultado[0]);
    }

    public static function desativar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        if ($id === (int) $req->usuario->id) {
            throw new AppError('Você não pode desativar o próprio usuário.');
        }
        $resultado = executar(
            "UPDATE usuarios SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP
              WHERE id = \$1 AND ativo = TRUE RETURNING id",
            [$id],
        );
        if (!$resultado) {
            throw new AppError('Usuário não encontrado ou já inativo.', 404);
        }
        semConteudo();
    }
}
