<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/conexao.php';

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';
$perfilEsperado = ($_POST['perfil'] ?? 'ELEITOR') === 'ADMIN' ? 'ADMIN' : 'ELEITOR';

if ($email === '' || $senha === '') {
    $_SESSION['erro_login'] = 'Preencha e-mail e senha.';
    header('Location: ../index.php');
    exit;
}

$sql = 'SELECT id, nome, email, senha, perfil FROM usuarios WHERE email = :email AND perfil = :perfil LIMIT 1';
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':email'  => $email,
    ':perfil' => $perfilEsperado,
]);

$usuario = $stmt->fetch();

$senhaValida = false;
if ($usuario) {
    // Aceita tanto senha com password_hash() quanto texto puro dos dados de teste
    $senhaValida = password_verify($senha, $usuario['senha'])
        || hash_equals($usuario['senha'], $senha);
}

if ($usuario && $senhaValida) {
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['nome']       = $usuario['nome'];
    $_SESSION['email']      = $usuario['email'];
    $_SESSION['perfil']     = $usuario['perfil'];

    if ($usuario['perfil'] === 'ADMIN') {
        header('Location: painel_admin.php');
    } else {
        header('Location: painel_eleitor.php');
    }
    exit;
}

$_SESSION['erro_login'] = $perfilEsperado === 'ADMIN'
    ? 'Credenciais de administrador inválidas.'
    : 'E-mail ou senha inválidos.';

header('Location: ../index.php');
exit;