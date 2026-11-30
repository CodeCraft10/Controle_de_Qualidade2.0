<?php
declare(strict_types=1);

final class CriteriosController
{
    private const TIPOS = ['BOOLEANO', 'NUMERICO', 'TEXTO'];

    private static function limites($tipo, $minimo, $maximo)
    {
        if ($tipo !== 'NUMERICO') {
            return [null, null];
        }
        $min = $minimo === null || $minimo === '' ? null : $minimo;
        $max = $maximo === null || $maximo === '' ? null : $maximo;
        if (($min !== null && (!is_numeric($min) || !is_finite((float) $min))) || ($max !== null && (!is_numeric($max) || !is_finite((float) $max)))) {
            throw new AppError('Os limites do critério devem ser números.');
        }
        if ($min !== null && $max !== null && $min > $max) {
            throw new AppError('O valor mínimo não pode ser maior que o máximo.');
        }
        return [$min, $max];
    }

    public static function listar(stdClass $req): void
    {
        $todos = ($req->query->todos ?? null) === 'true' && $req->usuario->perfil !== 'INSPETOR';
        $resultado = executar("SELECT * FROM criterios " . ($todos ? '' : 'WHERE ativo = TRUE') . " ORDER BY nome");
        json($resultado);
    }

    public static function buscar(stdClass $req): void
    {
        $resultado = executar('SELECT * FROM criterios WHERE id = $1', [idValido($req->params->id)]);
        if (!$resultado) {
            throw new AppError('Critério não encontrado.', 404);
        }
        json($resultado[0]);
    }

    public static function criar(stdClass $req): void
    {
        $tipo = valorPermitido(($req->body->tipo ?? null), self::TIPOS, 'tipo');
        [$minimo, $maximo] = self::limites($tipo, ($req->body->valor_minimo ?? null), ($req->body->valor_maximo ?? null));
        $resultado = executar(
            "INSERT INTO criterios (nome, descricao, tipo, valor_minimo, valor_maximo)
              VALUES (\$1, \$2, \$3, \$4, \$5) RETURNING *",
            [textoObrigatorio(($req->body->nome ?? null), 'nome', 120), textoOpcional(($req->body->descricao ?? null), 'descricao'), $tipo, $minimo, $maximo],
        );
        json($resultado[0], 201);
    }

    public static function atualizar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $usado = executar(
            "SELECT 1 FROM checklist_itens ci JOIN respostas_inspecao r ON r.checklist_item_id = ci.id
              JOIN inspecoes i ON i.id = r.inspecao_id WHERE ci.criterio_id = \$1 AND i.status = 'FINALIZADA' LIMIT 1",
            [$id],
        );
        if ($usado) {
            throw new AppError('Um critério usado em inspeção finalizada não pode ser alterado.', 409);
        }
        $atual = executar('SELECT * FROM criterios WHERE id = $1', [$id]);
        if (!$atual) {
            throw new AppError('Critério não encontrado.', 404);
        }
        $criterio = $atual[0];
        $tipo = !property_exists($req->body, 'tipo') ? $criterio->tipo : valorPermitido(($req->body->tipo ?? null), self::TIPOS, 'tipo');
        [$minimo, $maximo] = self::limites($tipo,
            !property_exists($req->body, 'valor_minimo') ? $criterio->valor_minimo : ($req->body->valor_minimo ?? null),
            !property_exists($req->body, 'valor_maximo') ? $criterio->valor_maximo : ($req->body->valor_maximo ?? null));
        $resultado = executar(
            "UPDATE criterios SET nome = \$1, descricao = \$2, tipo = \$3, valor_minimo = \$4,
                  valor_maximo = \$5, atualizado_em = CURRENT_TIMESTAMP WHERE id = \$6 RETURNING *",
            [
                !property_exists($req->body, 'nome') ? $criterio->nome : textoObrigatorio(($req->body->nome ?? null), 'nome', 120),
                !property_exists($req->body, 'descricao') ? $criterio->descricao : textoOpcional(($req->body->descricao ?? null), 'descricao'),
                $tipo, $minimo, $maximo, $id,
            ],
        );
        json($resultado[0]);
    }

    public static function desativar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $emUso = executar(
            "SELECT 1 FROM checklist_itens ci JOIN checklists c ON c.id = ci.checklist_id
              WHERE ci.criterio_id = \$1 AND c.ativo = TRUE LIMIT 1", [$id],
        );
        if ($emUso) {
            throw new AppError('Remova o critério dos checklists ativos antes de desativá-lo.', 409);
        }
        $resultado = executar(
            'UPDATE criterios SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP WHERE id = $1 AND ativo = TRUE RETURNING id', [$id],
        );
        if (!$resultado) {
            throw new AppError('Critério não encontrado ou já inativo.', 404);
        }
        semConteudo();
    }
}
