<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Limpa os dados da sessão.
$_SESSION = [];

// Remove também o cookie da sessão do navegador.
if (ini_get('session.use_cookies')) {
    $configuracaoCookie = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $configuracaoCookie['path'],
        $configuracaoCookie['domain'],
        $configuracaoCookie['secure'],
        $configuracaoCookie['httponly']
    );
}

session_destroy();

header('Location: /votacao/login.php');
exit;
