<?php
function dataNoPassado($dataHora)
{
    if (trim($dataHora) === '') {
        return false;
    }

    $fuso = new DateTimeZone('America/Sao_Paulo');

    $data  = new DateTime($dataHora, $fuso);
    $agora = new DateTime('now', $fuso);

    return $data < $agora;
}
