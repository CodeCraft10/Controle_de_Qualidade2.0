<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/database.php';

try {
    banco()->exec(
        'CREATE TABLE IF NOT EXISTS migrations (
            nome VARCHAR(255) PRIMARY KEY,
            executada_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
        )',
    );
    foreach (glob(RAIZ . '/database/migrations/*.sql') as $caminho) {
        $nome = basename($caminho);
        $aplicada = transacao(function () use ($nome, $caminho): bool {
            banco()->exec('LOCK TABLE migrations IN EXCLUSIVE MODE');
            if (executar('SELECT 1 FROM migrations WHERE nome = $1', [$nome])) {
                return false;
            }
            banco()->exec(file_get_contents($caminho));
            executar('INSERT INTO migrations (nome) VALUES ($1)', [$nome]);
            return true;
        });
        if ($aplicada) {
            echo "Migração executada: {$nome}\n";
        }
    }
} catch (Throwable $erro) {
    fwrite(STDERR, 'Erro ao executar migrações: ' . $erro->getMessage() . PHP_EOL);
    exit(1);
}
