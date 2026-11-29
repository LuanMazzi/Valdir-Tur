<?php
// Confere se a pessoa já tem 18 anos completos
function maiorDeIdade($dataNascimento, $idadeMinima = 18, $hoje = 'today')
{
    $nascimento = DateTime::createFromFormat('!Y-m-d', $dataNascimento);

    // Data vazia, errada ou que não existe (ex: 30/02)
    if (!$nascimento || $nascimento->format('Y-m-d') !== $dataNascimento) {
        return false;
    }

    $hoje = new DateTime($hoje);

    // Data no futuro não vale
    if ($nascimento > $hoje) {
        return false;
    }

    // diff()->y = quantos anos completos entre o nascimento e hoje
    return $nascimento->diff($hoje)->y >= $idadeMinima;
}
