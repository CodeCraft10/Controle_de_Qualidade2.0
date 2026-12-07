<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

class ConfiguracaoBancoException extends RuntimeException {}

function schemaBanco(): string
{
    $schema = ambiente('DATABASE_SCHEMA', 'public');
    if (!preg_match('/\A[a-z_][a-z0-9_]{0,62}\z/', $schema)) {
        throw new ConfiguracaoBancoException('DATABASE_SCHEMA inválido.');
    }
    return $schema;
}

function banco(bool $diagnostico = false): PDO
{
    static $pdo;
    if ($pdo === null || $diagnostico) {
        $url = parse_url(ambiente('DATABASE_URL'));
        if (empty($url['host']) || empty($url['path'])) {
            throw new ConfiguracaoBancoException('Configure DATABASE_URL com a URL do PostgreSQL.');
        }
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $url['host'],
            $url['port'] ?? 5432,
            rawurldecode(substr($url['path'], 1))
        );
        parse_str($url['query'] ?? '', $opcoes);
        if (in_array($opcoes['sslmode'] ?? null, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
            $dsn .= ';sslmode=' . $opcoes['sslmode'];
        }
        if ($diagnostico) {
            $dsn .= ';connect_timeout=5';
        }
        $schema = schemaBanco();
        $conexao = new PDO($dsn, rawurldecode($url['user'] ?? ''), rawurldecode($url['pass'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        ]);
        if ($diagnostico) {
            $conexao->exec('SET statement_timeout = 3000');
        }
        $conexao->exec("SET TIME ZONE 'UTC'");
        $conexao->exec('SET search_path TO "' . $schema . '"');
        $atual = $conexao->query('SELECT current_schema()')->fetchColumn();
        if ($atual !== $schema) {
            throw new ConfiguracaoBancoException('Schema configurado inexistente ou inacessível.');
        }
        if ($diagnostico) {
            return $conexao;
        }
        $pdo = $conexao;
    }
    return $pdo;
}

function verificarBanco(): bool
{
    $resultado = banco(true)->query('SELECT 1')->fetchColumn();
    return $resultado === 1 || $resultado === '1';
}

function executar(string $sql, array $parametros = []): array
{
    $valores = [];
    $sql = preg_replace_callback('/\$(\d+)/', function (array $partes) use (&$valores, $parametros): string {
        $valores[] = $parametros[(int) $partes[1] - 1];
        return '?';
    }, $sql);
    $consulta = banco()->prepare($sql);
    foreach ($valores as $indice => $valor) {
        $tipo = match (true) {
            $valor === null => PDO::PARAM_NULL,
            is_bool($valor) => PDO::PARAM_BOOL,
            is_int($valor) => PDO::PARAM_INT,
            default => PDO::PARAM_STR,
        };
        $consulta->bindValue($indice + 1, $valor, $tipo);
    }
    $consulta->execute();
    $linhas = $consulta->columnCount() ? $consulta->fetchAll() : [];
    foreach ($linhas as $linha) {
        for ($i = 0; $i < $consulta->columnCount(); $i++) {
            $coluna = $consulta->getColumnMeta($i);
            $nome = $coluna['name'];
            if ($linha->$nome !== null && in_array($coluna['native_type'], ['timestamp', 'timestamptz'], true)) {
                $linha->$nome = (new DateTimeImmutable($linha->$nome))->format('Y-m-d\TH:i:s.v\Z');
            }
            if ($linha->$nome !== null && $coluna['native_type'] === 'numeric') {
                $linha->$nome = (string) $linha->$nome;
            }
        }
    }
    return $linhas;
}

function transacao(callable $operacao): mixed
{
    $pdo = banco();
    $pdo->beginTransaction();
    try {
        $resultado = $operacao();
        $pdo->commit();
        return $resultado;
    } catch (Throwable $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erro;
    }
}
