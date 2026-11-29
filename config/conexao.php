<?php
// Dados de acesso ao banco (XAMPP)
$host = 'localhost';
$usuario = 'root';
$senha = '';
$banco = 'bdvaldirtur';

// Abre a conexão
$conexao = new mysqli($host, $usuario, $senha, $banco);

// Pra acentos e ç funcionarem certinho
$conexao->set_charset("utf8mb4");

// Se não conseguir conectar, para tudo e mostra o erro
if ($conexao->connect_error) {
    die("Falha na conexão: " . $conexao->connect_error);
}
?>
