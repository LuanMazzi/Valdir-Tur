<?php
function dataNoPassado($data, $hora = '')
{
    if (trim($data) === '') {
        return false;
    }

    $fuso = new DateTimeZone('America/Sao_Paulo');

    if (trim($hora) === '') {
        return new DateTime($data, $fuso) < new DateTime('today', $fuso);
    }

    return new DateTime("$data $hora", $fuso) < new DateTime('now', $fuso);
}

function duracaoDaViagem($dataSaida, $dataRetorno)
{
    $inicio = strtotime($dataSaida);
    $fim    = strtotime($dataRetorno);

    if (!$inicio || !$fim || $fim < $inicio) {
        return '00:00:00';
    }

    $dias = (int) round(($fim - $inicio) / 86400) + 1;

    return sprintf('%02d:00:00', $dias * 24);
}
