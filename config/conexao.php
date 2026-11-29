<?php
$host = 'localhost';
$usuario = 'root';
$senha = '';
$banco = 'bdvaldirtur';

$conexao = new mysqli($host, $usuario, $senha, $banco);

$conexao->set_charset("utf8mb4");

if ($conexao->connect_error) {
    die("Falha na conexão: " . $conexao->connect_error);
}
?>
