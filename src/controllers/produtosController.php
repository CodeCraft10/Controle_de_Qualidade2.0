<?php
declare(strict_types=1);

final class ProdutosController
{
    public static function listar(stdClass $req): void
    {
        $somenteAtivos = ($req->query->todos ?? null) !== 'true' || $req->usuario->perfil === 'INSPETOR';
        $resultado = executar(
            "SELECT id, codigo, nome, descricao, ativo, criado_em, atualizado_em
              FROM produtos " . ($somenteAtivos ? 'WHERE ativo = TRUE' : '') . " ORDER BY nome",
        );
        json($resultado);
    }

    public static function buscar(stdClass $req): void
    {
        $resultado = executar('SELECT * FROM produtos WHERE id = $1', [idValido($req->params->id)]);
        if (!$resultado) {
            throw new AppError('Produto não encontrado.', 404);
        }
        json($resultado[0]);
    }

    public static function criar(stdClass $req): void
    {
        $dados = [
            mb_strtoupper(textoObrigatorio(($req->body->codigo ?? null), 'codigo', 50)),
            textoObrigatorio(($req->body->nome ?? null), 'nome', 120),
            textoOpcional(($req->body->descricao ?? null), 'descricao'),
        ];
        $resultado = executar(
            "INSERT INTO produtos (codigo, nome, descricao) VALUES (\$1, \$2, \$3) RETURNING *",
            $dados,
        );
        json($resultado[0], 201);
    }

    public static function atualizar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $atual = executar('SELECT * FROM produtos WHERE id = $1', [$id]);
        if (!$atual) {
            throw new AppError('Produto não encontrado.', 404);
        }
        $produto = $atual[0];
        $codigo = !property_exists($req->body, 'codigo') ? $produto->codigo : mb_strtoupper(textoObrigatorio(($req->body->codigo ?? null), 'codigo', 50));
        $nome = !property_exists($req->body, 'nome') ? $produto->nome : textoObrigatorio(($req->body->nome ?? null), 'nome', 120);
        $descricao = !property_exists($req->body, 'descricao') ? $produto->descricao : textoOpcional(($req->body->descricao ?? null), 'descricao');
        $resultado = executar(
            "UPDATE produtos SET codigo = \$1, nome = \$2, descricao = \$3, atualizado_em = CURRENT_TIMESTAMP
              WHERE id = \$4 RETURNING *",
            [$codigo, $nome, $descricao, $id],
        );
        json($resultado[0]);
    }

    public static function desativar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $emUso = executar(
            "SELECT 1 FROM lotes l JOIN inspecoes i ON i.lote_id = l.id
              WHERE l.produto_id = \$1 AND i.status = 'EM_ANDAMENTO' LIMIT 1",
            [$id],
        );
        if ($emUso) {
            throw new AppError('O produto possui uma inspeção em andamento e não pode ser desativado.', 409);
        }
        $resultado = executar(
            'UPDATE produtos SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP WHERE id = $1 AND ativo = TRUE RETURNING id',
            [$id],
        );
        if (!$resultado) {
            throw new AppError('Produto não encontrado ou já inativo.', 404);
        }
        semConteudo();
    }
}
