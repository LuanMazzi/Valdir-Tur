<?php

function midiaLista($midia)
{
    if (empty($midia)) {
        return [];
    }

    return array_values(array_filter(array_map('trim', explode(',', $midia))));
}

function midiaEhVideo($nomeArquivo)
{
    $extensoesVideo = ['mp4', 'mov', 'avi', 'webm'];
    $extensao = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));

    return in_array($extensao, $extensoesVideo, true);
}

function midiaPrimeiraImagem($midia)
{
    foreach (midiaLista($midia) as $nomeArquivo) {
        if (!midiaEhVideo($nomeArquivo)) {
            return $nomeArquivo;
        }
    }

    return null;
}
