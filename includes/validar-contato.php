<?php
function validarRG($rg)
{
    $rg = strtoupper(preg_replace('/[.\-\s]/', '', $rg));

    if (!preg_match('/^[0-9]{8}[0-9X]$/', $rg)) {
        return false;
    }

    return !preg_match('/^(\d)\1+$/', $rg);
}

function validarTelefone($telefone)
{
    $telefone = preg_replace('/[()\-\s]/', '', $telefone);

    if (!preg_match('/^[0-9]{10,11}$/', $telefone)) {
        return false;
    }

    if (preg_match('/^(\d)\1+$/', $telefone)) {
        return false;
    }

    $ddds = [11, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 24, 27, 28, 31, 32, 33, 34, 35, 37, 38,
             41, 42, 43, 44, 45, 46, 47, 48, 49, 51, 53, 54, 55, 61, 62, 63, 64, 65, 66, 67, 68, 69,
             71, 73, 74, 75, 77, 79, 81, 82, 83, 84, 85, 86, 87, 88, 89, 91, 92, 93, 94, 95, 96, 97, 98, 99];

    if (!in_array((int) substr($telefone, 0, 2), $ddds, true)) {
        return false;
    }

    $numero = substr($telefone, 2);

    return strlen($numero) === 9 ? $numero[0] === '9' : (bool) preg_match('/^[2-5]/', $numero);
}

function validarCEP($cep)
{
    $cep = preg_replace('/[.\-\s]/', '', $cep);

    return (bool) preg_match('/^[0-9]{8}$/', $cep);
}

function formatarCPF($cpf)
{
    $numeros = preg_replace('/[.\-\s]/', '', $cpf);

    if (!preg_match('/^[0-9]{11}$/', $numeros)) {
        return trim($cpf);
    }

    return substr($numeros, 0, 3) . '.' . substr($numeros, 3, 3) . '.' . substr($numeros, 6, 3) . '-' . substr($numeros, 9, 2);
}

function formatarCNPJ($cnpj)
{
    $valor = strtoupper(preg_replace('/[.\/\-\s]/', '', $cnpj));

    if (!preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $valor)) {
        return strtoupper(trim($cnpj));
    }

    return substr($valor, 0, 2) . '.' . substr($valor, 2, 3) . '.' . substr($valor, 5, 3) . '/' . substr($valor, 8, 4) . '-' . substr($valor, 12, 2);
}

function formatarRG($rg)
{
    $valor = strtoupper(preg_replace('/[.\-\s]/', '', $rg));

    if (!preg_match('/^[0-9]{8}[0-9X]$/', $valor)) {
        return strtoupper(trim($rg));
    }

    return substr($valor, 0, 2) . '.' . substr($valor, 2, 3) . '.' . substr($valor, 5, 3) . '-' . substr($valor, 8, 1);
}

function formatarCEP($cep)
{
    $numeros = preg_replace('/[.\-\s]/', '', $cep);

    if (!preg_match('/^[0-9]{8}$/', $numeros)) {
        return trim($cep);
    }

    return substr($numeros, 0, 5) . '-' . substr($numeros, 5, 3);
}

function formatarTelefone($telefone)
{
    $numeros = preg_replace('/[()\-\s]/', '', $telefone);

    if (!preg_match('/^[0-9]{10,11}$/', $numeros)) {
        return trim($telefone);
    }

    $corte = strlen($numeros) - 4;

    return '(' . substr($numeros, 0, 2) . ') ' . substr($numeros, 2, $corte - 2) . '-' . substr($numeros, $corte);
}
