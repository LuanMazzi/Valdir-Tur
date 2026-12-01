<?php
function numeroInteiroEntre($valor, $minimo, $maximo = PHP_INT_MAX)
{
    return filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimo, 'max_range' => $maximo]]) !== false;
}

function validarNumerosVeiculo($capacidadeTotal, $ano, $capacidadePrimeiroAndar = '', $capacidadeSegundoAndar = '')
{
    $anoMaximo = (int) date('Y') + 1;

    if (!numeroInteiroEntre($capacidadeTotal, 1)) {
        return 'A capacidade total precisa ser um número inteiro maior que zero.';
    }

    if (!numeroInteiroEntre($ano, 1950, $anoMaximo)) {
        return "Informe um ano entre 1950 e $anoMaximo.";
    }

    foreach ([$capacidadePrimeiroAndar, $capacidadeSegundoAndar] as $capacidadeAndar) {
        if ($capacidadeAndar !== '' && !numeroInteiroEntre($capacidadeAndar, 1)) {
            return 'A capacidade de cada andar precisa ser um número inteiro maior que zero.';
        }
    }

    return '';
}
