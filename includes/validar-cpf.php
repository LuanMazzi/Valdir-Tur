<?php
// Confere se o CPF é válido (11 números, sem ponto e traço)
function validarCPF($cpf)
{
    // Tem que ter exatamente 11 números
    if (!preg_match('/^[0-9]{11}$/', $cpf)) {
        return false;
    }

    // CPF com tudo igual (111.111.111-11) não vale
    if (preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    // Conta dos 2 dígitos finais (os verificadores)
    for ($posicaoDigito = 9; $posicaoDigito < 11; $posicaoDigito++) {
        $soma = 0;
        for ($posicao = 0; $posicao < $posicaoDigito; $posicao++) {
            $soma += $cpf[$posicao] * (($posicaoDigito + 1) - $posicao);
        }
        $digito = ((10 * $soma) % 11) % 10;

        if ($cpf[$posicaoDigito] != $digito) {
            return false;
        }
    }

    return true;
}
