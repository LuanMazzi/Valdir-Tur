<?php
// Confere se o CNPJ é válido (14 caracteres, sem pontuação).
// Aceita o CNPJ só de números e o novo com letras.
function validarCNPJ($cnpj)
{
    $cnpj = strtoupper($cnpj);

    if (!preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $cnpj)) {
        return false;
    }

    // CNPJ com tudo igual não vale
    if (preg_match('/^(.)\1{13}$/', $cnpj)) {
        return false;
    }

    // Conta dos 2 dígitos finais, com pesos de 2 a 9 da direita pra esquerda
    for ($posicaoDigito = 12; $posicaoDigito < 14; $posicaoDigito++) {
        $soma = 0;
        $peso = 2;

        for ($posicao = $posicaoDigito - 1; $posicao >= 0; $posicao--) {
            // Cada caractere vira um número (código ASCII - 48), assim as letras também entram na conta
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
