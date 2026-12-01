<?php

// Inicia a sessão para controlar o acesso dos usuários.
if (session_status() !== PHP_SESSION_ACTIVE) 
    session_start();

// Disponibiliza a conexão com o banco de dados.
require_once __DIR__ . '/conexao.php';


// --------------------------------------------------
// PROTEÇÃO E ACESSO
// --------------------------------------------------

function exigirLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) 
    {
        header('Location: /votacao/login.php');
        exit;
    }
}

function exigirAdministrador(): void
{
    exigirLogin();

    if ($_SESSION['perfil'] !== 'ADMIN') 
    {
        header('Location: /votacao/login.php');
        exit;
    }
}

function exigirEleitor(): void
{
    exigirLogin();

    if ($_SESSION['perfil'] !== 'ELEITOR') 
    {
        header('Location: /votacao/admin/index.php');
        exit;
    }
}


// --------------------------------------------------
// MENSAGENS DO SISTEMA
// --------------------------------------------------

function salvarMensagem(string $mensagem, string $tipo = 'ok'): void
{
    $_SESSION['mensagem'] = [
        'texto' => $mensagem,
        'tipo' => $tipo
    ];
}

function exibirMensagem(): void
{
    if (!isset($_SESSION['mensagem'])) 
        return;

    $mensagem = $_SESSION['mensagem'];

    echo '<p class="msg ' . escapar($mensagem['tipo']) . '">';
    echo escapar($mensagem['texto']);
    echo '</p>';

    unset($_SESSION['mensagem']);
}


// --------------------------------------------------
// SEGURANÇA NA EXIBIÇÃO DE DADOS
// --------------------------------------------------

function escapar($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// --------------------------------------------------
// ESTRUTURA DAS PÁGINAS
// --------------------------------------------------

function iniciarPagina(string $titulo): void
{
    echo '<!DOCTYPE html>';
    echo '<html lang="pt-br">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . escapar($titulo) . '</title>';
    echo '<link rel="stylesheet" href="/votacao/assets/style.css">';
    echo '</head>';
    echo '<body>';

    echo '<header>';
    echo '<b>Sistema de Votação Eletrônica</b>';
    echo '<nav>';

    if (isset($_SESSION['usuario_id'])) 
    {
        echo escapar($_SESSION['nome']);
        echo ' · ';
        echo '<a href="/votacao/logout.php">Sair</a>';
    }

    echo '</nav>';
    echo '</header>';
    echo '<main>';
}

function finalizarPagina(): void
{
    echo '</main>';
    echo '</body>';
    echo '</html>';
}


// --------------------------------------------------
// FORMATAÇÃO DE DATA
// --------------------------------------------------

function formatarDataBrasileira($data): string
{
    if (!$data) 
        return '—';

    return date('d/m/Y H:i', strtotime($data));
}
