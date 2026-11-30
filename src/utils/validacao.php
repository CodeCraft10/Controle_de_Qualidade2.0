<?php
declare(strict_types=1);

function textoObrigatorio(mixed $valor, string $campo, int $maximo = 255): string
{
    if (!is_string($valor) || trim($valor) === '') {
        throw new AppError("O campo {$campo} é obrigatório.");
    }
    return textoOpcional($valor, $campo, $maximo);
}

function textoOpcional(mixed $valor, string $campo, int $maximo = 1000): ?string
{
    if ($valor === null || $valor === '') {
        return null;
    }
    if (!is_string($valor) || str_contains($valor, "\0")) {
        throw new AppError("O campo {$campo} deve ser um texto.");
    }
    $texto = trim($valor);
    if (mb_strlen($texto) > $maximo) {
        throw new AppError("O campo {$campo} deve ter no máximo {$maximo} caracteres.");
    }
    return $texto === '' ? null : $texto;
}

function idValido(mixed $valor, string $campo = 'id'): int
{
    if (!is_numeric($valor) || $valor < 1 || $valor > 2147483647 || (float) $valor !== (float) (int) $valor) {
        throw new AppError("O campo {$campo} é inválido.");
    }
    return (int) $valor;
}

function valorPermitido(mixed $valor, array $permitidos, string $campo): string
{
    if (!in_array($valor, $permitidos, true)) {
        throw new AppError("O campo {$campo} deve ser: " . implode(', ', $permitidos) . '.');
    }
    return $valor;
}

function emailValido(mixed $valor): string
{
    $email = mb_strtolower(textoObrigatorio($valor, 'email', 180));
    if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/uD', $email)) {
        throw new AppError('O e-mail informado é inválido.');
    }
    return $email;
}

function senhaValida(mixed $valor): string
{
    if (!is_string($valor) || mb_strlen($valor) < 8 || strlen($valor) > 72 || str_contains($valor, "\0")) {
        throw new AppError('A senha deve ter entre 8 caracteres e 72 bytes.');
    }
    return $valor;
}

function booleanoValido(mixed $valor, string $campo): bool
{
    if (!is_bool($valor)) {
        throw new AppError("O campo {$campo} deve ser verdadeiro ou falso.");
    }
    return $valor;
}
