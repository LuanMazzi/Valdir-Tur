<?php
function validarCPF($cpf)
{
    $cpf = preg_replace('/[.\-\s]/', '', $cpf);

    if (!preg_match('/^[0-9]{11}$/', $cpf)) {
        return false;
    }

    if (preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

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
