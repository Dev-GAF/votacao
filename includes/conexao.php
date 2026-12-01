<?php

// Dados de acesso ao MySQL do XAMPP.
$servidor = 'localhost';
$usuario = 'root';
$senha = '';
$bancoDeDados = 'votacao';

try 
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conexao = new mysqli(
        $servidor,
        $usuario,
        $senha,
        $bancoDeDados
    );

    $conexao->set_charset('utf8mb4');
} 
catch (mysqli_sql_exception $erro) 
{
    http_response_code(500);
    exit('Não foi possível conectar ao banco. Confira se o MySQL está iniciado e se os dados de conexão estão corretos.');
}
