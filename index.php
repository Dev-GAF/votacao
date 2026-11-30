<?php
require_once __DIR__ . '/includes/funcoes.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['perfil'] === 'ADMIN') {
    header('Location: admin/index.php');
} else {
    header('Location: eleicoes_abertas.php');
}

exit;
