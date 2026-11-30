<?php
declare(strict_types=1);

final class LotesController
{
    private static function quantidadeValida(mixed $valor): int
    {
        if (!is_numeric($valor) || $valor < 1 || $valor > 2147483647 || (float) $valor !== (float) (int) $valor) {
            throw new AppError('A quantidade deve ser um número inteiro positivo.');
        }
        return (int) $valor;
    }

    private static function dataValida(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (!is_string($valor) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $valor, $partes)
            || !checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            throw new AppError('A data de fabricação deve estar no formato AAAA-MM-DD.');
        }
        return $valor;
    }

    private static function validarProduto($id)
    {
        $produto = executar('SELECT 1 FROM produtos WHERE id = $1 AND ativo = TRUE', [$id]);
        if (!$produto) {
            throw new AppError('Produto não encontrado ou inativo.', 404);
        }
    }

    public static function listar(stdClass $req): void
    {
        $parametros = [];
        $filtros = [];
        if ($req->query->produto_id ?? null) {
            $parametros[] = idValido(($req->query->produto_id ?? null), 'produto_id');
            $filtros[] = "l.produto_id = \$" . (count($parametros));
        }
        if ($req->query->status ?? null) {
            $parametros[] = ($req->query->status ?? null);
            $filtros[] = "l.status = \$" . (count($parametros));
        }
        if (($req->query->todos ?? null) !== 'true' || $req->usuario->perfil === 'INSPETOR') {
            $filtros[] = 'l.ativo = TRUE';
        }
        $where = $filtros ? "WHERE " . (implode(' AND ', $filtros)) : '';
        $resultado = executar(
            "SELECT l.*, p.codigo AS produto_codigo, p.nome AS produto_nome
              FROM lotes l JOIN produtos p ON p.id = l.produto_id " . ($where) . "
              ORDER BY l.criado_em DESC",
            $parametros,
        );
        json($resultado);
    }

    public static function buscar(stdClass $req): void
    {
        $resultado = executar(
            "SELECT l.*, p.codigo AS produto_codigo, p.nome AS produto_nome
              FROM lotes l JOIN produtos p ON p.id = l.produto_id WHERE l.id = \$1",
            [idValido($req->params->id)],
        );
        if (!$resultado) {
            throw new AppError('Lote não encontrado.', 404);
        }
        json($resultado[0]);
    }

    public static function criar(stdClass $req): void
    {
        $produtoId = idValido(($req->body->produto_id ?? null), 'produto_id');
        self::validarProduto($produtoId);
        $resultado = executar(
            "INSERT INTO lotes (produto_id, codigo, quantidade, data_fabricacao)
              VALUES (\$1, \$2, \$3, \$4) RETURNING *",
            [$produtoId, mb_strtoupper(textoObrigatorio(($req->body->codigo ?? null), 'codigo', 50)), self::quantidadeValida($req->body->quantidade ?? null), self::dataValida($req->body->data_fabricacao ?? null)],
        );
        json($resultado[0], 201);
    }

    public static function atualizar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $atual = executar('SELECT * FROM lotes WHERE id = $1', [$id]);
        if (!$atual) {
            throw new AppError('Lote não encontrado.', 404);
        }
        if ($atual[0]->status !== 'PENDENTE') {
            throw new AppError('Somente lotes pendentes podem ser alterados.', 409);
        }
        $lote = $atual[0];
        $produtoId = !property_exists($req->body, 'produto_id') ? $lote->produto_id : idValido(($req->body->produto_id ?? null), 'produto_id');
        self::validarProduto($produtoId);
        $resultado = executar(
            "UPDATE lotes SET produto_id = \$1, codigo = \$2, quantidade = \$3, data_fabricacao = \$4,
                  atualizado_em = CURRENT_TIMESTAMP WHERE id = \$5 AND status = 'PENDENTE' RETURNING *",
            [
                $produtoId,
                !property_exists($req->body, 'codigo') ? $lote->codigo : mb_strtoupper(textoObrigatorio(($req->body->codigo ?? null), 'codigo', 50)),
                !property_exists($req->body, 'quantidade') ? $lote->quantidade : self::quantidadeValida($req->body->quantidade ?? null),
                !property_exists($req->body, 'data_fabricacao') ? $lote->data_fabricacao : self::dataValida($req->body->data_fabricacao ?? null),
                $id,
            ],
        );
        if (!$resultado) {
            throw new AppError('Somente lotes pendentes podem ser alterados.', 409);
        }
        json($resultado[0]);
    }

    public static function desativar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $resultado = executar(
            "UPDATE lotes SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP
              WHERE id = \$1 AND ativo = TRUE AND status = 'PENDENTE' RETURNING id",
            [$id],
        );
        if (!$resultado) {
            throw new AppError('Lote não encontrado, já inativo ou possui inspeção.', 409);
        }
        semConteudo();
    }
}
