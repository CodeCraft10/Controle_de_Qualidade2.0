<?php
declare(strict_types=1);

final class NaoConformidadesController
{
    private const SEVERIDADES = ['BAIXA', 'MEDIA', 'ALTA', 'CRITICA'];
    private const STATUS = ['ABERTA', 'EM_ANALISE', 'RESOLVIDA'];

    public static function obterInspecao($id, $usuario)
    {
        $resultado = executar('SELECT id, inspetor_id FROM inspecoes WHERE id = $1', [$id]);
        if (!$resultado) {
            throw new AppError('Inspeção não encontrada.', 404);
        }
        if ($usuario->perfil === 'INSPETOR' && (float) ($resultado[0]->inspetor_id) !== (float) ($usuario->id)) {
            throw new AppError('Você não tem permissão para acessar esta inspeção.', 403);
        }
        return $resultado[0];
    }

    public static function listar(stdClass $req): void
    {
        $parametros = [];
        $filtros = [];
        if ($req->usuario->perfil === 'INSPETOR') {
            $parametros[] = $req->usuario->id;
            $filtros[] = "i.inspetor_id = \$" . (count($parametros));
        }
        if ($req->query->inspecao_id ?? null) {
            $parametros[] = idValido(($req->query->inspecao_id ?? null), 'inspecao_id');
            $filtros[] = "nc.inspecao_id = \$" . (count($parametros));
        }
        if ($req->query->status ?? null) {
            $parametros[] = valorPermitido(($req->query->status ?? null), self::STATUS, 'status');
            $filtros[] = "nc.status = \$" . (count($parametros));
        }
        $where = $filtros ? "WHERE " . (implode(' AND ', $filtros)) : '';
        $resultado = executar(
            "SELECT nc.*, u.nome AS criado_por_nome, COUNT(e.id)::int AS total_evidencias
              FROM nao_conformidades nc JOIN inspecoes i ON i.id = nc.inspecao_id
              JOIN usuarios u ON u.id = nc.criado_por LEFT JOIN evidencias e ON e.nao_conformidade_id = nc.id
              " . ($where) . " GROUP BY nc.id, u.nome ORDER BY nc.criado_em DESC", $parametros,
        );
        json($resultado);
    }

    public static function buscar(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $resultado = executar('SELECT * FROM nao_conformidades WHERE id = $1', [$id]);
        if (!$resultado) {
            throw new AppError('Não conformidade não encontrada.', 404);
        }
        self::obterInspecao($resultado[0]->inspecao_id, $req->usuario);
        $evidencias = executar(
            "SELECT id, nome_original, mime_type, tamanho, enviado_por, criado_em
              FROM evidencias WHERE nao_conformidade_id = \$1 ORDER BY criado_em", [$id],
        );
        json([...(array) $resultado[0], 'evidencias' => $evidencias]);
    }

    public static function criar(stdClass $req): void
    {
        $inspecaoId = idValido(($req->body->inspecao_id ?? null), 'inspecao_id');
        self::obterInspecao($inspecaoId, $req->usuario);
        $respostaId = ($req->body->resposta_id ?? null) ? idValido(($req->body->resposta_id ?? null), 'resposta_id') : null;
        if ($respostaId) {
            $resposta = executar(
                'SELECT 1 FROM respostas_inspecao WHERE id = $1 AND inspecao_id = $2', [$respostaId, $inspecaoId],
            );
            if (!$resposta) {
                throw new AppError('A resposta não pertence à inspeção informada.', 409);
            }
        }
        $resultado = executar(
            "INSERT INTO nao_conformidades (inspecao_id, resposta_id, descricao, severidade, criado_por)
              VALUES (\$1, \$2, \$3, \$4, \$5) RETURNING *",
            [
                $inspecaoId, $respostaId, textoObrigatorio(($req->body->descricao ?? null), 'descricao', 2000),
                valorPermitido(($req->body->severidade ?? null), self::SEVERIDADES, 'severidade'), $req->usuario->id,
            ],
        );
        json($resultado[0], 201);
    }

    public static function atualizarStatus(stdClass $req): void
    {
        $id = idValido($req->params->id);
        $status = valorPermitido(($req->body->status ?? null), self::STATUS, 'status');
        $resultado = executar(
            "UPDATE nao_conformidades SET status = \$1, atualizado_em = CURRENT_TIMESTAMP WHERE id = \$2 RETURNING *", [$status, $id],
        );
        if (!$resultado) {
            throw new AppError('Não conformidade não encontrada.', 404);
        }
        json($resultado[0]);
    }
}
