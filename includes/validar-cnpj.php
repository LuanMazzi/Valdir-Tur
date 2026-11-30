<?php
function validarCNPJ($cnpj)
{
    $cnpj = strtoupper(preg_replace('/[.\/\-\s]/', '', $cnpj));

    if (!preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $cnpj)) {
        return false;
    }

    if (preg_match('/^(.)\1{13}$/', $cnpj)) {
        return false;
    }

    for ($posicaoDigito = 12; $posicaoDigito < 14; $posicaoDigito++) {
        $soma = 0;
        $peso = 2;

        for ($posicao = $posicaoDigito - 1; $posicao >= 0; $posicao--) {
            $soma += (ord($cnpj[$posicao]) - 48) * $peso;
            $peso = $peso == 9 ? 2 : $peso + 1;
        }

        $resto = $soma % 11;
        $digito = $resto < 2 ? 0 : 11 - $resto;

        if ($cnpj[$posicaoDigito] != $digito) {
            return false;
        }
    }

    return true;
}
