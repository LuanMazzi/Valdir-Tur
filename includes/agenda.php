<?php
// Agenda dos ônibus: não deixa o mesmo veículo em dois fretamentos ao mesmo tempo.

// Só esses status ocupam o ônibus. Orçamento, rascunho e cancelado não reservam nada.
const STATUS_QUE_BLOQUEIAM = ['Aprovado', 'Em andamento', 'Concluído'];

const INICIO_FRETAMENTO_SQL = "TIMESTAMP(fretamento.dataSaida, COALESCE(fretamento.horaSaida, '00:00:00'))";
const FIM_FRETAMENTO_SQL    = "TIMESTAMP(fretamento.dataRetorno, COALESCE(fretamento.horaRetorno, '23:59:59'))";

function inicioDoPeriodo($data, $hora = ''): string
{
    return $data ? $data . ' ' . ($hora ?: '00:00:00') : '';
}

function fimDoPeriodo($data, $hora = ''): string
{
    return $data ? $data . ' ' . ($hora ?: '23:59:59') : '';
}

function formatarDataHora($data, $hora = ''): string
{
    return date('d/m/Y', strtotime($data)) . ($hora ? ' ' . substr($hora, 0, 5) : '');
}

// Procura se o veículo já tem outro fretamento nesse período.
// Se tiver, devolve esse fretamento. Se estiver livre, devolve null.
// $ignorarId serve na edição, pra não dar conflito com o próprio fretamento.
function buscarConflitoAgenda($conexao, $idVeiculo, $saida, $retorno, $ignorarId = 0)
{
    $periodo = periodoParaSql($saida, $retorno);

    if (!$periodo || !(int) $idVeiculo) {
        return null;
    }

    [$saidaSql, $retornoSql] = $periodo;
    $idVeiculo = (int) $idVeiculo;
    $ignorarId = (int) $ignorarId;
    $statusSql = "'" . implode("','", STATUS_QUE_BLOQUEIAM) . "'";

    // Dá conflito quando o outro fretamento começa antes do nosso terminar
    // e termina depois do nosso começar (ou seja, as datas se cruzam)
    $sql = "SELECT fretamento.idFretamento, fretamento.destino, fretamento.dataSaida, fretamento.horaSaida,
                   fretamento.dataRetorno, fretamento.horaRetorno, veiculo.nomeIdentificacao
            FROM tbFretamento fretamento
            JOIN tbVeiculo veiculo ON veiculo.idVeiculo = fretamento.idVeiculo
            WHERE fretamento.idVeiculo = $idVeiculo
              AND fretamento.idFretamento <> $ignorarId
              AND fretamento.status IN ($statusSql)
              AND " . INICIO_FRETAMENTO_SQL . " < '$retornoSql'
              AND " . FIM_FRETAMENTO_SQL . " > '$saidaSql'
            LIMIT 1";

    return mysqli_fetch_assoc(mysqli_query($conexao, $sql)) ?: null;
}

function mensagemConflitoAgenda($conflito)
{
    return sprintf(
        'O veículo %s já está reservado de %s até %s (fretamento nº %d, destino %s).',
        $conflito['nomeIdentificacao'],
        formatarDataHora($conflito['dataSaida'], $conflito['horaSaida']),
        formatarDataHora($conflito['dataRetorno'], $conflito['horaRetorno']),
        $conflito['idFretamento'],
        $conflito['destino']
    );
}

// Usada na hora de salvar. Confere as datas e se o ônibus está livre.
// Devolve o texto do erro, ou '' se estiver tudo certo.
function validarAgendaFretamento($conexao, $idVeiculo, $saida, $retorno, $status, $ignorarId = 0)
{
    $inicio = strtotime($saida);
    $fim    = strtotime($retorno);

    if (!$inicio || !$fim) {
        return 'Informe a data de saída e a data de retorno.';
    }

    if ($fim <= $inicio) {
        return 'A data de retorno deve ser depois da data de saída.';
    }

    // Se não for aprovado (ex: só um orçamento), pode salvar mesmo com conflito
    if (!in_array($status, STATUS_QUE_BLOQUEIAM, true)) {
        return '';
    }

    $conflito = buscarConflitoAgenda($conexao, $idVeiculo, $saida, $retorno, $ignorarId);

    if (!$conflito) {
        return '';
    }

    return mensagemConflitoAgenda($conflito) . ' Escolha outro veículo ou outras datas.';
}

function periodoParaSql($saida, $retorno)
{
    $inicio = strtotime($saida);
    $fim    = strtotime($retorno);

    if (!$inicio || !$fim || $fim <= $inicio) {
        return null;
    }

    return [date('Y-m-d H:i:s', $inicio), date('Y-m-d H:i:s', $fim)];
}

function formatarPeriodo($saida, $retorno)
{
    return date('d/m/Y', strtotime($saida)) . ' a ' . date('d/m/Y', strtotime($retorno));
}

function buscarPacotesNoPeriodo($conexao, $saida, $retorno)
{
    $periodo = periodoParaSql($saida, $retorno);
    if (!$periodo) {
        return [];
    }

    [$saidaSql, $retornoSql] = $periodo;

    $sql = "SELECT nomePacote, dataSaida, dataRetorno
            FROM tbpacote
            WHERE status = 'Ativo'
              AND TIMESTAMP(dataSaida, '00:00:00') < '$retornoSql'
              AND TIMESTAMP(dataRetorno, '23:59:59') > '$saidaSql'
            ORDER BY dataSaida";

    return mysqli_fetch_all(mysqli_query($conexao, $sql), MYSQLI_ASSOC);
}

function buscarFretamentosNoPeriodo($conexao, $saida, $retorno)
{
    $periodo = periodoParaSql($saida, $retorno);
    if (!$periodo) {
        return [];
    }

    [$saidaSql, $retornoSql] = $periodo;
    $statusSql = "'" . implode("','", STATUS_QUE_BLOQUEIAM) . "'";

    $sql = "SELECT fretamento.idFretamento, fretamento.destino, fretamento.dataSaida, fretamento.dataRetorno, veiculo.nomeIdentificacao
            FROM tbFretamento fretamento
            LEFT JOIN tbVeiculo veiculo ON veiculo.idVeiculo = fretamento.idVeiculo
            WHERE fretamento.status IN ($statusSql)
              AND " . INICIO_FRETAMENTO_SQL . " < '$retornoSql'
              AND " . FIM_FRETAMENTO_SQL . " > '$saidaSql'
            ORDER BY fretamento.dataSaida, fretamento.horaSaida";

    return mysqli_fetch_all(mysqli_query($conexao, $sql), MYSQLI_ASSOC);
}

function mensagemPacotesNoPeriodo($pacotes)
{
    if (!$pacotes) {
        return '';
    }

    $itens = array_map(function ($pacote) {
        return $pacote['nomePacote'] . ' (' . formatarPeriodo($pacote['dataSaida'], $pacote['dataRetorno']) . ')';
    }, $pacotes);

    $inicio = count($pacotes) === 1 ? 'Atenção: existe um pacote nesse período: ' : 'Atenção: existem pacotes nesse período: ';

    return $inicio . implode('; ', $itens) . '. Confira se vai ter ônibus disponível.';
}

function mensagemFretamentosNoPeriodo($fretamentos)
{
    if (!$fretamentos) {
        return '';
    }

    $itens = array_map(function ($fretamento) {
        return 'nº ' . $fretamento['idFretamento'] . ' para ' . trim(explode(',', $fretamento['destino'])[0])
            . ' com o ' . $fretamento['nomeIdentificacao']
            . ' (' . formatarPeriodo($fretamento['dataSaida'], $fretamento['dataRetorno']) . ')';
    }, $fretamentos);

    $inicio = count($fretamentos) === 1 ? 'Atenção: existe um fretamento nesse período: ' : 'Atenção: existem fretamentos nesse período: ';

    return $inicio . implode('; ', $itens) . '. Confira se vai ter ônibus disponível para o pacote.';
}
