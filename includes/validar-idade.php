<?php
function maiorDeIdade($dataNascimento, $idadeMinima = 18, $hoje = 'today')
{
    $nascimento = DateTime::createFromFormat('!Y-m-d', $dataNascimento);

    if (!$nascimento || $nascimento->format('Y-m-d') !== $dataNascimento) {
        return false;
    }

    $hoje = new DateTime($hoje);

    if ($nascimento > $hoje) {
        return false;
    }

    return $nascimento->diff($hoje)->y >= $idadeMinima;
}

function dataNascimentoValida($dataNascimento, $anoMinimo = 1900)
{
    $nascimento = DateTime::createFromFormat('!Y-m-d', $dataNascimento);

    if (!$nascimento || $nascimento->format('Y-m-d') !== $dataNascimento) {
        return false;
    }

    return (int) $nascimento->format('Y') >= $anoMinimo && $nascimento <= new DateTime('today');
}
