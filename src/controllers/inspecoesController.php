<?php
declare(strict_types=1);

final class InspecoesController
{
    private static function podeAcessar($inspecao, $usuario)
    {
        return $usuario->perfil !== 'INSPETOR' || (float) ($inspecao->inspetor_id) === (float) ($usuario->id);
    }

    private static function validarAcesso($inspecao, $usuario)
    {
        if (!self::podeAcessar($inspecao, $usuario)) {
            throw new AppError('Você não tem permissão para acessar esta inspeção.', 403);
        }
    }

    public static function listar(stdClass $req): void
    {
        $pagina = max((int) ($req->query->pagina ?? null) ?: 1, 1);
        $limite = min(max((int) ($req->query->limite ?? null) ?: 20, 1), 100);
        $parametros = [];
        $filtros = [];
        if ($req->usuario->perfil === 'INSPETOR') {
            $parametros[] = $req->usuario->id;
            $filtros[] = "i.inspetor_id = \$" . (count($parametros));
        } elseif ($req->query->inspetor_id ?? null) {
            $parametros[] = idValido(($req->query->inspetor_id ?? null), 'inspetor_id');
            $filtros[] = "i.inspetor_id = \$" . (count($parametros));
        }
        if ($req->query->lote_id ?? null) {
            $parametros[] = idValido(($req->query->lote_id ?? null), 'lote_id');
            $filtros[] = "i.lote_id = \$" . (count($parametros));
        }
        if ($req->query->status ?? null) {
            $parametros[] = valorPermitido(($req->query->status ?? null), ['EM_ANDAMENTO', 'FINALIZADA'], 'status');
            $filtros[] = "i.status = \$" . (count($parametros));
        }
        if ($req->query->de ?? null) {
            $parametros[] = ($req->query->de ?? null);
            $filtros[] = "i.iniciada_em >= \$" . (count($parametros));
        }
        if ($req->query->ate ?? null) {
            $parametros[] = ($req->query->ate ?? null);
            $filtros[] = "i.iniciada_em < (\$" . (count($parametros)) . "::date + INTERVAL '1 day')";
        }
        $where = $filtros ? "WHERE " . (implode(' AND ', $filtros)) : '';
        $contagem = executar("SELECT COUNT(*)::int AS total FROM inspecoes i " . ($where), $parametros);
        $parametros[] = $limite;
        $parametros[] = ($pagina - 1) * $limite;
        $resultado = executar(
            "SELECT i.*, l.codigo AS lote_codigo, p.nome AS produto_nome, c.nome AS checklist_nome,
                            u.nome AS inspetor_nome
              FROM inspecoes i
              JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
              JOIN checklists c ON c.id = i.checklist_id JOIN usuarios u ON u.id = i.inspetor_id
              " . ($where) . " ORDER BY i.iniciada_em DESC LIMIT \$" . (count($parametros) - 1) . " OFFSET \$" . (count($parametros)),
            $parametros,
        );
        json(['dados' => $resultado, 'pagina' => $pagina, 'limite' => $limite, 'total' => $contagem[0]->total]);
    }

    private static function carregar($id)
    {
        $resultado = executar(
            "SELECT i.*, l.codigo AS lote_codigo, p.id AS produto_id, p.nome AS produto_nome,
                            c.nome AS checklist_nome, u.nome AS inspetor_nome
              FROM inspecoes i JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
              JOIN checklists c ON c.id = i.checklist_id JOIN usuarios u ON u.id = i.inspetor_id
              WHERE i.id = \$1", [$id],
        );
        if (!$resultado) {
            throw new AppError('Inspeção não encontrada.', 404);
        }
        $respostas = executar(
            "SELECT r.*, ci.ordem, ci.obrigatorio, c.nome AS criterio_nome, c.tipo,
                            c.valor_minimo, c.valor_maximo
              FROM checklist_itens ci JOIN criterios c ON c.id = ci.criterio_id
              LEFT JOIN respostas_inspecao r ON r.checklist_item_id = ci.id AND r.inspecao_id = \$1
              WHERE ci.checklist_id = \$2 ORDER BY ci.ordem",
            [$id, $resultado[0]->checklist_id],
        );
        $inspecao = $resultado[0];
        $inspecao->respostas = $respostas;
        return $inspecao;
    }

    public static function buscar(stdClass $req): void
    {
        $inspecao = self::carregar(idValido($req->params->id));
        self::validarAcesso($inspecao, $req->usuario);
        json($inspecao);
    }

    public static function iniciar(stdClass $req): void
    {
        $loteId = idValido(($req->body->lote_id ?? null), 'lote_id');
        $checklistId = idValido(($req->body->checklist_id ?? null), 'checklist_id');
        $inspetorId = $req->usuario->perfil === 'INSPETOR'
            ? (int) $req->usuario->id : idValido(($req->body->inspetor_id ?? null), 'inspetor_id');
        $observacao = textoOpcional(($req->body->observacao ?? null), 'observacao');

        $id = transacao(function () use ($loteId, $checklistId, $inspetorId, $observacao) {
            $lote = executar('SELECT * FROM lotes WHERE id = $1 AND ativo = TRUE FOR UPDATE', [$loteId]);
            if (!$lote) {
                throw new AppError('Lote não encontrado ou inativo.', 404);
            }
            if (!in_array($lote[0]->status, ['PENDENTE', 'INSPECIONADO'], true)) {
                throw new AppError('O lote já possui uma inspeção em andamento.', 409);
            }
            executar('SELECT id FROM checklists WHERE id = $1 FOR UPDATE', [$checklistId]);
            $checklist = executar(
                "SELECT c.id, COUNT(ci.id)::int AS itens FROM checklists c
                  LEFT JOIN checklist_itens ci ON ci.checklist_id = c.id
                  WHERE c.id = \$1 AND c.ativo = TRUE GROUP BY c.id", [$checklistId],
            );
            if (!$checklist || !$checklist[0]->itens) {
                throw new AppError('Checklist não encontrado, inativo ou sem itens.', 404);
            }
            $inspetor = executar(
                "SELECT id FROM usuarios WHERE id = \$1 AND perfil = 'INSPETOR' AND ativo = TRUE", [$inspetorId],
            );
            if (!$inspetor) {
                throw new AppError('Inspetor não encontrado ou inativo.', 404);
            }
            $aberta = executar(
                "SELECT 1 FROM inspecoes WHERE lote_id = \$1 AND status = 'EM_ANDAMENTO' LIMIT 1", [$loteId],
            );
            if ($aberta) {
                throw new AppError('O lote já possui uma inspeção em andamento.', 409);
            }
            $criada = executar(
                "INSERT INTO inspecoes (lote_id, checklist_id, inspetor_id, observacao)
                  VALUES (\$1, \$2, \$3, \$4) RETURNING id", [$loteId, $checklistId, $inspetorId, $observacao],
            );
            executar(
                "UPDATE lotes SET status = 'EM_INSPECAO', atualizado_em = CURRENT_TIMESTAMP WHERE id = \$1", [$loteId],
            );
            return $criada[0]->id;
        });
        json(self::carregar($id), 201);
    }

    private static function validarResposta($item, $body)
    {
        $valorBooleano = null;
        $valorNumerico = null;
        $valorTexto = null;
        $conforme = $body->conforme ?? null;
        $valor = $body->valor ?? null;
        if ($item->tipo === 'BOOLEANO') {
            if (!is_bool($valor)) {
                throw new AppError('O valor do critério deve ser verdadeiro ou falso.');
            }
            $valorBooleano = $valor;
        } elseif ($item->tipo === 'NUMERICO') {
            $valorNumerico = is_numeric($valor) ? (float) $valor : NAN;
            if (!is_finite($valorNumerico)) {
                throw new AppError('O valor do critério deve ser numérico.');
            }
            if ($item->valor_minimo !== null || $item->valor_maximo !== null) {
                $conforme = ($item->valor_minimo === null || $valorNumerico >= (float) ($item->valor_minimo))
                    && ($item->valor_maximo === null || $valorNumerico <= (float) ($item->valor_maximo));
            }
        } else {
            $valorTexto = textoOpcional($valor, 'valor', 2000);
            if ($valorTexto === null) {
                throw new AppError('O valor do critério é obrigatório.');
            }
        }
        if (!is_bool($conforme)) {
            throw new AppError('Informe se a resposta está conforme.');
        }
        return [$valorBooleano, $valorNumerico, $valorTexto, $conforme];
    }

    public static function responder(stdClass $req): void
    {
        $inspecaoId = idValido($req->params->id);
        $itemId = idValido($req->params->itemId, 'item_id');
        $resposta = transacao(function () use ($inspecaoId, $itemId, $req) {
            $inspecao = executar('SELECT * FROM inspecoes WHERE id = $1 FOR UPDATE', [$inspecaoId]);
            if (!$inspecao) {
                throw new AppError('Inspeção não encontrada.', 404);
            }
            self::validarAcesso($inspecao[0], $req->usuario);
            if ($inspecao[0]->status !== 'EM_ANDAMENTO') {
                throw new AppError('Uma inspeção finalizada não pode ser alterada.', 409);
            }
            $item = executar(
                "SELECT ci.id, c.tipo, c.valor_minimo, c.valor_maximo FROM checklist_itens ci
                  JOIN criterios c ON c.id = ci.criterio_id WHERE ci.id = \$1 AND ci.checklist_id = \$2",
                [$itemId, $inspecao[0]->checklist_id],
            );
            if (!$item) {
                throw new AppError('Item não pertence ao checklist da inspeção.', 404);
            }
            $valor = self::validarResposta($item[0], $req->body);
            $observacao = textoOpcional(($req->body->observacao ?? null), 'observacao');
            $resultado = executar(
                "INSERT INTO respostas_inspecao
                      (inspecao_id, checklist_item_id, valor_booleano, valor_numerico, valor_texto, conforme, observacao)
                  VALUES (\$1, \$2, \$3, \$4, \$5, \$6, \$7)
                  ON CONFLICT (inspecao_id, checklist_item_id) DO UPDATE SET
                      valor_booleano = EXCLUDED.valor_booleano, valor_numerico = EXCLUDED.valor_numerico,
                      valor_texto = EXCLUDED.valor_texto, conforme = EXCLUDED.conforme,
                      observacao = EXCLUDED.observacao, respondida_em = CURRENT_TIMESTAMP RETURNING *",
                [$inspecaoId, $itemId, ...$valor, $observacao],
            );
            return $resultado[0];
        });
        json($resposta);
    }

    public static function finalizar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        transacao(function () use ($id, $req) {
            $resultado = executar('SELECT * FROM inspecoes WHERE id = $1 FOR UPDATE', [$id]);
            if (!$resultado) {
                throw new AppError('Inspeção não encontrada.', 404);
            }
            $inspecao = $resultado[0];
            self::validarAcesso($inspecao, $req->usuario);
            if ($inspecao->status === 'FINALIZADA') {
                throw new AppError('A inspeção já foi finalizada.', 409);
            }
            $pendentes = executar(
                "SELECT COUNT(*)::int AS total FROM checklist_itens ci
                  LEFT JOIN respostas_inspecao r ON r.checklist_item_id = ci.id AND r.inspecao_id = \$1
                  WHERE ci.checklist_id = \$2 AND ci.obrigatorio = TRUE AND r.id IS NULL",
                [$id, $inspecao->checklist_id],
            );
            if ($pendentes[0]->total > 0) {
                throw new AppError("A inspeção possui " . ($pendentes[0]->total) . " item(ns) obrigatório(s) sem resposta.", 409);
            }
            executar(
                "UPDATE inspecoes SET status = 'FINALIZADA', finalizada_em = CURRENT_TIMESTAMP WHERE id = \$1", [$id],
            );
            executar(
                "UPDATE lotes SET status = 'INSPECIONADO', atualizado_em = CURRENT_TIMESTAMP WHERE id = \$1", [$inspecao->lote_id],
            );
        });
        json(self::carregar($id));
    }
}
