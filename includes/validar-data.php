<?php
// Diz se a data/hora (ex: "2026-11-20T08:00") já passou
function dataNoPassado($dataHora)
{
    // Campo vazio: quem cuida é o required do formulário
    if (trim($dataHora) === '') {
        return false;
    }

    // Usa sempre o horário de Brasília
    $fuso = new DateTimeZone('America/Sao_Paulo');

    $data  = new DateTime($dataHora, $fuso);
    $agora = new DateTime('now', $fuso);

    return $data < $agora;
}
