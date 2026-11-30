<?php
declare(strict_types=1);

final class ChecklistsController
{
    private static function validarItens(mixed $itens): array
    {
        if (!is_array($itens) || !$itens) {
            throw new AppError('O checklist deve possuir ao menos um critério.');
        }
        $criterios = [];
        foreach ($itens as $indice => $item) {
            $id = idValido($item->criterio_id ?? null, 'criterio_id');
            if (isset($criterios[$id])) {
                throw new AppError('Um critério não pode ser repetido no checklist.');
            }
            $criterios[$id] = (object) [
                'criterioId' => $id,
                'obrigatorio' => property_exists($item, 'obrigatorio') ? booleanoValido($item->obrigatorio, 'obrigatorio') : true,
                'ordem' => $indice + 1,
            ];
        }
        return array_values($criterios);
    }

    private static function conferirCriterios(array $itens): void
    {
        $marcadores = implode(', ', array_map(static fn (int $i): string => chr(36) . ($i + 1), array_keys($itens)));
        $resultado = executar(
            "SELECT id FROM criterios WHERE ativo = TRUE AND id IN ({$marcadores})",
            array_column($itens, 'criterioId'),
        );
        if (count($resultado) !== count($itens)) {
            throw new AppError('Um ou mais critérios não existem ou estão inativos.', 404);
        }
    }

    private static function carregar(int $id): array
    {
        $checklist = executar('SELECT * FROM checklists WHERE id = $1', [$id]);
        if (!$checklist) {
            throw new AppError('Checklist não encontrado.', 404);
        }
        $itens = executar(
            "SELECT ci.id, ci.criterio_id, ci.obrigatorio, ci.ordem, c.nome, c.descricao,
                            c.tipo, c.valor_minimo, c.valor_maximo
              FROM checklist_itens ci JOIN criterios c ON c.id = ci.criterio_id
              WHERE ci.checklist_id = \$1 ORDER BY ci.ordem", [$id],
        );
        return [...(array) $checklist[0], 'itens' => $itens];
    }

    public static function listar(stdClass $req): void
    {
        $todos = ($req->query->todos ?? null) === 'true' && $req->usuario->perfil !== 'INSPETOR';
        $resultado = executar("SELECT * FROM checklists " . ($todos ? '' : 'WHERE ativo = TRUE') . " ORDER BY nome");
        json($resultado);
    }

    public static function buscar(stdClass $req): void
    {
        json(self::carregar(idValido($req->params->id)));
    }

    public static function criar(stdClass $req): void
    {
        $nome = textoObrigatorio(($req->body->nome ?? null), 'nome', 120);
        $descricao = textoOpcional(($req->body->descricao ?? null), 'descricao');
        $itens = self::validarItens($req->body->itens ?? null);
        $id = transacao(function () use ($nome, $descricao, $itens) {
            self::conferirCriterios($itens);
            $checklist = executar(
                'INSERT INTO checklists (nome, descricao) VALUES ($1, $2) RETURNING id', [$nome, $descricao],
            );
            foreach ($itens as $item) {
                executar(
                    "INSERT INTO checklist_itens (checklist_id, criterio_id, obrigatorio, ordem)
                      VALUES (\$1, \$2, \$3, \$4)",
                    [$checklist[0]->id, $item->criterioId, $item->obrigatorio, $item->ordem],
                );
            }
            return $checklist[0]->id;
        });
        json(self::carregar($id), 201);
    }

    public static function atualizar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $atual = executar('SELECT * FROM checklists WHERE id = $1', [$id]);
        if (!$atual) {
            throw new AppError('Checklist não encontrado.', 404);
        }
        $resultado = executar(
            "UPDATE checklists SET nome = \$1, descricao = \$2, atualizado_em = CURRENT_TIMESTAMP
              WHERE id = \$3 RETURNING *",
            [
                !property_exists($req->body, 'nome') ? $atual[0]->nome : textoObrigatorio(($req->body->nome ?? null), 'nome', 120),
                !property_exists($req->body, 'descricao') ? $atual[0]->descricao : textoOpcional(($req->body->descricao ?? null), 'descricao'),
                $id,
            ],
        );
        json($resultado[0]);
    }

    public static function substituirItens(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $itens = self::validarItens($req->body->itens ?? null);
        transacao(function () use ($id, $itens) {
            $checklist = executar('SELECT id FROM checklists WHERE id = $1 AND ativo = TRUE FOR UPDATE', [$id]);
            if (!$checklist) {
                throw new AppError('Checklist não encontrado ou inativo.', 404);
            }
            $usado = executar('SELECT 1 FROM inspecoes WHERE checklist_id = $1 LIMIT 1', [$id]);
            if ($usado) {
                throw new AppError('Os itens de um checklist já usado em inspeção não podem ser alterados.', 409);
            }
            self::conferirCriterios($itens);
            executar('DELETE FROM checklist_itens WHERE checklist_id = $1', [$id]);
            foreach ($itens as $item) {
                executar(
                    "INSERT INTO checklist_itens (checklist_id, criterio_id, obrigatorio, ordem)
                      VALUES (\$1, \$2, \$3, \$4)", [$id, $item->criterioId, $item->obrigatorio, $item->ordem],
                );
            }
        });
        json(self::carregar($id));
    }

    public static function desativar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $emUso = executar(
            "SELECT 1 FROM inspecoes WHERE checklist_id = \$1 AND status = 'EM_ANDAMENTO' LIMIT 1", [$id],
        );
        if ($emUso) {
            throw new AppError('O checklist possui inspeção em andamento e não pode ser desativado.', 409);
        }
        $resultado = executar(
            'UPDATE checklists SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP WHERE id = $1 AND ativo = TRUE RETURNING id', [$id],
        );
        if (!$resultado) {
            throw new AppError('Checklist não encontrado ou já inativo.', 404);
        }
        semConteudo();
    }
} . ($i + 1), array_keys($itens)));
        $resultado = executar(
            "SELECT id FROM criterios WHERE ativo = TRUE AND id IN ({$marcadores})",
            array_column($itens, 'criterioId'),
        );
        if (count($resultado) !== $itens) {
            throw new AppError('Um ou mais critérios não existem ou estão inativos.', 404);
        }
    }

    private static function carregar($id)
    {
        $checklist = executar('SELECT * FROM checklists WHERE id = $1', [$id]);
        if (!$checklist) {
            throw new AppError('Checklist não encontrado.', 404);
        }
        $itens = executar(
            "SELECT ci.id, ci.criterio_id, ci.obrigatorio, ci.ordem, c.nome, c.descricao,
                            c.tipo, c.valor_minimo, c.valor_maximo
              FROM checklist_itens ci JOIN criterios c ON c.id = ci.criterio_id
              WHERE ci.checklist_id = \$1 ORDER BY ci.ordem", [$id],
        );
        return { ...checklist[0], $itens: $itens };
    }

    public static function listar(stdClass $req): void
    {
        $todos = ($req->query->todos ?? null) === 'true' && $req->usuario->perfil !== 'INSPETOR';
        $resultado = executar("SELECT * FROM checklists " . ($todos ? '' : 'WHERE ativo = TRUE') . " ORDER BY nome");
        json($resultado);
    }

    public static function buscar(stdClass $req): void
    {
        json(self::carregar(idValido($req->params->id)));
    }

    public static function criar(stdClass $req): void
    {
        $nome = textoObrigatorio(($req->body->nome ?? null), 'nome', 120);
        $descricao = textoOpcional(($req->body->descricao ?? null), 'descricao');
        $itens = self::validarItens($req->body->itens ?? null);
        $id = transacao(function () use (CAPTURAS) {
            self::conferirCriterios($itens);
            $checklist = executar(
                'INSERT INTO checklists (nome, descricao) VALUES ($1, $2) RETURNING id', [$nome, $descricao],
            );
            foreach ($itens as $item) {
                executar(
                    "INSERT INTO checklist_itens (checklist_id, criterio_id, obrigatorio, ordem)
                      VALUES (\$1, \$2, \$3, \$4)",
                    [$checklist[0]->id, $item->criterioId, $item->obrigatorio, $item->ordem],
                );
            }
            return $checklist[0]->id;
        });
        json(self::carregar($id), 201);
    }

    public static function atualizar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $atual = executar('SELECT * FROM checklists WHERE id = $1', [$id]);
        if (!$atual) {
            throw new AppError('Checklist não encontrado.', 404);
        }
        $resultado = executar(
            "UPDATE checklists SET nome = \$1, descricao = \$2, atualizado_em = CURRENT_TIMESTAMP
              WHERE id = \$3 RETURNING *",
            [
                !property_exists($req->body, 'nome') ? $atual[0]->nome : textoObrigatorio(($req->body->nome ?? null), 'nome', 120),
                !property_exists($req->body, 'descricao') ? $atual[0]->descricao : textoOpcional(($req->body->descricao ?? null), 'descricao'),
                $id,
            ],
        );
        json($resultado[0]);
    }

    public static function substituirItens(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $itens = self::validarItens($req->body->itens ?? null);
        transacao(function () use (CAPTURAS) {
            $checklist = executar('SELECT id FROM checklists WHERE id = $1 AND ativo = TRUE', [$id]);
            if (!$checklist) {
                throw new AppError('Checklist não encontrado ou inativo.', 404);
            }
            $usado = executar('SELECT 1 FROM inspecoes WHERE checklist_id = $1 LIMIT 1', [$id]);
            if ($usado) {
                throw new AppError('Os itens de um checklist já usado em inspeção não podem ser alterados.', 409);
            }
            self::conferirCriterios($itens);
            executar('DELETE FROM checklist_itens WHERE checklist_id = $1', [$id]);
            foreach ($itens as $item) {
                executar(
                    "INSERT INTO checklist_itens (checklist_id, criterio_id, obrigatorio, ordem)
                      VALUES (\$1, \$2, \$3, \$4)", [$id, $item->criterioId, $item->obrigatorio, $item->ordem],
                );
            }
        });
        json(self::carregar($id));
    }

    public static function desativar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $emUso = executar(
            "SELECT 1 FROM inspecoes WHERE checklist_id = \$1 AND status = 'EM_ANDAMENTO' LIMIT 1", [$id],
        );
        if ($emUso) {
            throw new AppError('O checklist possui inspeção em andamento e não pode ser desativado.', 409);
        }
        $resultado = executar(
            'UPDATE checklists SET ativo = FALSE, atualizado_em = CURRENT_TIMESTAMP WHERE id = $1 AND ativo = TRUE RETURNING id', [$id],
        );
        if (!$resultado) {
            throw new AppError('Checklist não encontrado ou já inativo.', 404);
        }
        semConteudo();
    }
}
