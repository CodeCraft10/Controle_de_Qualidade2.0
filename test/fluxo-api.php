<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/env.php';

function requisicao(string $metodo, string $rota, int $esperado, mixed $dados = null, string $token = ''): mixed
{
    $url = rtrim(ambiente('TEST_API_URL', 'http://127.0.0.1:3000'), '/');
    $curl = curl_init($url . '/api' . $rota);
    $headers = $token === '' ? [] : ['Authorization: Bearer ' . $token];
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($dados !== null) {
        if (!isset($dados['arquivo'])) {
            $headers[] = 'Content-Type: application/json';
            $dados = json_encode($dados, JSON_THROW_ON_ERROR);
        }
        curl_setopt($curl, CURLOPT_POSTFIELDS, $dados);
    }
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    $resposta = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $tipo = curl_getinfo($curl, CURLINFO_CONTENT_TYPE) ?? '';
    $erro = curl_error($curl);
    curl_close($curl);
    if ($status !== $esperado) {
        throw new RuntimeException("{$metodo} {$rota}: esperado {$esperado}, recebido {$status}. {$resposta} {$erro}");
    }
    return str_starts_with($tipo, 'application/json') ? json_decode($resposta, true, 512, JSON_THROW_ON_ERROR) : $resposta;
}

function conferir(bool $condicao, string $mensagem): void
{
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
}

if (getenv('TEST_API_URL') === false) {
    fwrite(STDERR, "Defina TEST_API_URL com o endereço da API ligada a um banco de testes.\n");
    exit(1);
}

$sufixo = bin2hex(random_bytes(4));
$senha = 'Senha123!';
$arquivo = tempnam(sys_get_temp_dir(), 'cq-');

try {
    conferir(requisicao('GET', '/saude', 200)['status'] === 'ok', 'A API não está saudável.');
    requisicao('GET', '/produtos', 401);
    requisicao('POST', '/auth/login', 401, ['email' => ambiente('ADMIN_EMAIL'), 'senha' => 'senha-incorreta']);
    $admin = requisicao('POST', '/auth/login', 200, [
        'email' => ambiente('ADMIN_EMAIL'), 'senha' => ambiente('ADMIN_PASSWORD'),
    ])['token'];
    $perfil = requisicao('GET', '/auth/perfil', 200, null, $admin);
    conferir($perfil['perfil'] === 'ADMIN' && !isset($perfil['senha_hash']), 'Perfil inválido.');

    $email = "inspetor-{$sufixo}@teste.com";
    $usuario = requisicao('POST', '/usuarios', 201, [
        'nome' => 'Inspetor', 'email' => $email, 'senha' => $senha, 'perfil' => 'INSPETOR',
    ], $admin);
    requisicao('PUT', '/usuarios/' . $usuario['id'], 200, ['nome' => 'Inspetor de testes'], $admin);
    $inspetor = requisicao('POST', '/auth/login', 200, ['email' => $email, 'senha' => $senha])['token'];
    requisicao('GET', '/usuarios', 403, null, $inspetor);
    requisicao('POST', '/produtos', 403, ['nome' => 'Bloqueado'], $inspetor);
    requisicao('DELETE', '/usuarios/' . $perfil['id'], 400, null, $admin);

    $produto = requisicao('POST', '/produtos', 201, ['codigo' => "PRD-{$sufixo}", 'nome' => 'Produto de teste'], $admin);
    requisicao('PUT', '/produtos/' . $produto['id'], 200, ['descricao' => 'Descrição'], $admin);
    requisicao('POST', '/produtos', 409, ['codigo' => "PRD-{$sufixo}", 'nome' => 'Duplicado'], $admin);
    $lote = requisicao('POST', '/lotes', 201, [
        'produto_id' => $produto['id'], 'codigo' => "LOTE-{$sufixo}", 'quantidade' => 20, 'data_fabricacao' => '2025-01-02',
    ], $admin);
    requisicao('PUT', '/lotes/' . $lote['id'], 200, ['quantidade' => 21], $admin);
    $criterio = requisicao('POST', '/criterios', 201, [
        'nome' => "Peso {$sufixo}", 'tipo' => 'NUMERICO', 'valor_minimo' => 10, 'valor_maximo' => 20,
    ], $admin);
    requisicao('PUT', '/criterios/' . $criterio['id'], 200, ['descricao' => 'Peso aferido'], $admin);
    $checklist = requisicao('POST', '/checklists', 201, [
        'nome' => "Recebimento {$sufixo}", 'itens' => [['criterio_id' => $criterio['id']]],
    ], $admin);
    $checklist = requisicao('PUT', '/checklists/' . $checklist['id'] . '/itens', 200, [
        'itens' => [['criterio_id' => $criterio['id'], 'obrigatorio' => true]],
    ], $admin);
    $item = $checklist['itens'][0]['id'];

    $inspecao = requisicao('POST', '/inspecoes', 201, [
        'lote_id' => $lote['id'], 'checklist_id' => $checklist['id'],
    ], $inspetor);
    $rota = '/inspecoes/' . $inspecao['id'];
    requisicao('POST', $rota . '/finalizar', 409, null, $inspetor);
    $resposta = requisicao('PUT', "{$rota}/respostas/{$item}", 200, ['valor' => 9], $inspetor);
    conferir($resposta['conforme'] === false, 'O limite numérico não foi aplicado.');
    requisicao('POST', $rota . '/finalizar', 200, null, $inspetor);
    requisicao('POST', $rota . '/finalizar', 409, null, $inspetor);
    requisicao('PUT', "{$rota}/respostas/{$item}", 409, ['valor' => 11], $inspetor);
    $loteInspecionado = requisicao('GET', '/lotes/' . $lote['id'], 200, null, $inspetor);
    conferir($loteInspecionado['status'] === 'INSPECIONADO', 'Status do lote após finalização inválido.');

    $nc = requisicao('POST', '/nao-conformidades', 201, [
        'inspecao_id' => $inspecao['id'], 'resposta_id' => $resposta['id'], 'descricao' => 'Peso fora do limite',
        'severidade' => 'MEDIA',
    ], $inspetor);
    $ocorrencia = '/nao-conformidades/' . $nc['id'];
    requisicao('PATCH', $ocorrencia . '/status', 200, ['status' => 'RESOLVIDA'], $admin);
    file_put_contents($arquivo, 'arquivo inválido');
    requisicao('POST', $ocorrencia . '/evidencias', 400, ['arquivo' => new CURLFile($arquivo)], $inspetor);
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/6d0AAAAASUVORK5CYII=');
    file_put_contents($arquivo, $png);
    $evidencia = requisicao('POST', $ocorrencia . '/evidencias', 201, [
        'arquivo' => new CURLFile($arquivo, 'image/png', 'amostra.png'),
    ], $inspetor);
    $download = requisicao('GET', $ocorrencia . '/evidencias/' . $evidencia['id'], 200, null, $inspetor);
    conferir($download === $png, 'O arquivo baixado difere do enviado.');

    requisicao('GET', '/inspecoes?limite=1&pagina=1', 200, null, $inspetor);
    requisicao('GET', '/relatorios/indicadores', 200, null, $admin);
    requisicao('GET', '/relatorios/dashboard', 200, null, $admin);
    requisicao('GET', '/relatorios/inspecoes', 200, null, $admin);
    $csv = requisicao('GET', '/relatorios/inspecoes?formato=csv', 200, null, $admin);
    conferir(str_starts_with($csv, "\xef\xbb\xbf" . 'id,status'), 'Cabeçalho CSV inválido.');
    echo "Fluxo da API concluído.\n";
} finally {
    unlink($arquivo);
}
