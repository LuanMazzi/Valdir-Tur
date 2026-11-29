<?php
// Funções da coluna `midia` (fotos e vídeos ficam salvos como texto, separados por vírgula)

// Transforma o texto do banco numa lista de arquivos
function midiaLista($midia)
{
    if (empty($midia)) {
        return [];
    }

    return array_values(array_filter(array_map('trim', explode(',', $midia))));
}

// Diz se o arquivo é vídeo, olhando a extensão
function midiaEhVideo($nomeArquivo)
{
    $extensoesVideo = ['mp4', 'mov', 'avi', 'webm'];
    $extensao = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));

    return in_array($extensao, $extensoesVideo, true);
}

// Primeira foto da lista (usada como capa nos cards), pulando os vídeos
function midiaPrimeiraImagem($midia)
{
    foreach (midiaLista($midia) as $nomeArquivo) {
        if (!midiaEhVideo($nomeArquivo)) {
            return $nomeArquivo;
        }
    }

    return null;
}
