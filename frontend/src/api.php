<?php
declare(strict_types=1);

function api(string $rota, string $metodo = 'GET', ?array $dados = null, bool $binario = false): mixed
{
    $base = rtrim(getenv('GP4_API_URL') ?: 'http://127.0.0.1:3000/api', '/');
    $chamada = curl_init($base . $rota);
    $headers = [];
    if (isset($_SESSION['token'])) {
        $headers[] = 'Authorization: Bearer ' . $_SESSION['token'];
    }
    curl_setopt_array($chamada, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($dados !== null) {
        if (!isset($dados['arquivo'])) {
            $headers[] = 'Content-Type: application/json';
            $dados = json_encode($dados, JSON_THROW_ON_ERROR);
        }
        curl_setopt($chamada, CURLOPT_POSTFIELDS, $dados);
    }
    curl_setopt($chamada, CURLOPT_HTTPHEADER, $headers);
    $resposta = curl_exec($chamada);
    $status = curl_getinfo($chamada, CURLINFO_RESPONSE_CODE);
    $tipo = curl_getinfo($chamada, CURLINFO_CONTENT_TYPE);
    curl_close($chamada);

    if ($resposta === false) {
        throw new RuntimeException('Não foi possível conectar à API.', 502);
    }
    if ($status >= 400) {
        $erro = json_decode($resposta, true);
        if ($status === 401) {
            unset($_SESSION['usuario'], $_SESSION['token']);
        }
        throw new RuntimeException($erro['mensagem'] ?? 'A API recusou a operação.', $status);
    }
    if ($status === 204) {
        return null;
    }
    return $binario ? ['conteudo' => $resposta, 'tipo' => $tipo] : json_decode($resposta, true, 512, JSON_THROW_ON_ERROR);
}
