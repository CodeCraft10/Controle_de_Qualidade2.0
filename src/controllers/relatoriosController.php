<?php
declare(strict_types=1);

final class RelatoriosController
{
    private static function filtrosPeriodo($query, $alias = 'i')
    {
        $parametros = [];
        $filtros = [];
        if (!empty($query->de)) {
            $parametros[] = $query->de;
            $filtros[] = ($alias) . ".iniciada_em >= \$" . (count($parametros)) . "::date";
        }
        if (!empty($query->ate)) {
            $parametros[] = $query->ate;
            $filtros[] = ($alias) . ".iniciada_em < (\$" . (count($parametros)) . "::date + INTERVAL '1 day')";
        }
        return [$parametros, $filtros ? "WHERE " . implode(' AND ', $filtros) : ''];
    }

    private static function percentual($parte, $total)
    {
        return $total ? round($parte / $total * 100, 2) : 0;
    }

    public static function indicadores(stdClass $req): void
    {
        [$parametros, $where] = self::filtrosPeriodo($req->query);
        $inspecoes = executar(
            "SELECT COUNT(*)::int AS total,
                            COUNT(*) FILTER (WHERE i.status = 'FINALIZADA')::int AS finalizadas,
                            COUNT(*) FILTER (WHERE i.status = 'EM_ANDAMENTO')::int AS em_andamento
              FROM inspecoes i " . $where, $parametros,
        );
        $respostas = executar(
            "SELECT COUNT(r.id)::int AS total,
                            COUNT(r.id) FILTER (WHERE r.conforme = TRUE)::int AS conformes
              FROM respostas_inspecao r JOIN inspecoes i ON i.id = r.inspecao_id " . $where, $parametros,
        );
        $naoConformidades = executar(
            "SELECT nc.severidade, nc.status, COUNT(*)::int AS total
              FROM nao_conformidades nc JOIN inspecoes i ON i.id = nc.inspecao_id
              " . $where . " GROUP BY nc.severidade, nc.status ORDER BY nc.severidade, nc.status", $parametros,
        );
        $dadosInspecoes = $inspecoes[0];
        $dadosRespostas = $respostas[0];
        json([
            'inspecoes' => [
                ...(array) $dadosInspecoes,
                'taxa_conclusao' => self::percentual($dadosInspecoes->finalizadas, $dadosInspecoes->total),
            ],
            'qualidade' => [
                'respostas' => $dadosRespostas->total,
                'respostas_conformes' => $dadosRespostas->conformes,
                'taxa_conformidade' => self::percentual($dadosRespostas->conformes, $dadosRespostas->total),
            ],
            'nao_conformidades' => $naoConformidades,
            'observacao' => 'Aprovação e reprovação de lotes dependem da regra ainda não definida pela equipe.',
        ]);
    }

    public static function dadosDashboard(stdClass $req): void
    {
        [$parametros, $where] = self::filtrosPeriodo($req->query);
        $resultado = executar(
            "SELECT i.iniciada_em, i.status, p.nome AS produto_nome,
                            COUNT(r.id)::int AS respostas,
                            COUNT(r.id) FILTER (WHERE r.conforme = FALSE)::int AS nao_conformes
              FROM inspecoes i JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
              LEFT JOIN respostas_inspecao r ON r.inspecao_id = i.id
              " . $where . " GROUP BY i.id, p.nome ORDER BY i.iniciada_em", $parametros,
        );
        $porDia = [];
        $porProduto = [];
        foreach ($resultado as $item) {
            $dia = substr($item->iniciada_em, 0, 10);
            $produto = $item->produto_nome;
            $porDia[$dia] ??= ['data' => $dia, 'total' => 0, 'finalizadas' => 0];
            $porDia[$dia]['total']++;
            if ($item->status === 'FINALIZADA') {
                $porDia[$dia]['finalizadas']++;
            }
            $porProduto[$produto] ??= ['produto' => $produto, 'inspecoes' => 0, 'respostas' => 0, 'nao_conformes' => 0];
            $porProduto[$produto]['inspecoes']++;
            $porProduto[$produto]['respostas'] += $item->respostas;
            $porProduto[$produto]['nao_conformes'] += $item->nao_conformes;
        }
        json(['por_dia' => array_values($porDia), 'por_produto' => array_values($porProduto)]);
    }

    public static function relatorioInspecoes(stdClass $req): void
    {
        [$parametros, $where] = self::filtrosPeriodo($req->query);
        $resultado = executar(
            "SELECT i.id, i.status, i.iniciada_em, i.finalizada_em, l.codigo AS lote,
                            p.codigo AS produto_codigo, p.nome AS produto, c.nome AS checklist,
                            u.nome AS inspetor,
                            COUNT(DISTINCT r.id)::int AS respostas,
                            COUNT(DISTINCT r.id) FILTER (WHERE r.conforme = FALSE)::int AS nao_conformes,
                            COUNT(DISTINCT nc.id)::int AS nao_conformidades
              FROM inspecoes i JOIN lotes l ON l.id = i.lote_id JOIN produtos p ON p.id = l.produto_id
              JOIN checklists c ON c.id = i.checklist_id JOIN usuarios u ON u.id = i.inspetor_id
              LEFT JOIN respostas_inspecao r ON r.inspecao_id = i.id
              LEFT JOIN nao_conformidades nc ON nc.inspecao_id = i.id
              " . $where . " GROUP BY i.id, l.codigo, p.codigo, p.nome, c.nome, u.nome ORDER BY i.iniciada_em DESC", $parametros,
        );
        if (($req->query->formato ?? null) !== 'csv') {
            json($resultado);
            return;
        }
        if (!$resultado) {
            throw new AppError('Não há dados para exportar no período informado.', 404);
        }
        $data = gmdate('Y-m-d');
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"relatorio-inspecoes-{$data}.csv\"");
        echo "\xef\xbb\xbf" . implode(',', array_keys((array) $resultado[0]));
        foreach ($resultado as $item) {
            $campos = array_map(
                static fn (mixed $valor): string => '"' . str_replace('"', '""', (string) $valor) . '"',
                (array) $item,
            );
            echo "\n" . implode(',', $campos);
        }
    }
}
