<?php
require_once __DIR__ . '/includes/funcoes.php';

// Se o usuário já estiver conectado, encaminha para a área correta.
if (isset($_SESSION['usuario_id'])) 
{
    if ($_SESSION['perfil'] === 'ADMIN') 
        header('Location: /votacao/admin/index.php');
    else 
        header('Location: /votacao/eleicoes_abertas.php');
    
    exit;
}

$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') 
{
    $email = trim($_POST['email'] ?? '');
    $senhaDigitada = $_POST['senha'] ?? '';

    $consultaUsuario = $conexao->prepare('SELECT id, nome, email, senha, perfil FROM usuarios WHERE email = ?');
    $consultaUsuario->bind_param('s', $email);
    $consultaUsuario->execute();
    $usuario = $consultaUsuario->get_result()->fetch_assoc();

    $senhaCorreta = false;

    if ($usuario)
    {
        // Aceita hash ou senha antiga em texto puro do banco de teste.
        $informacoesSenha = password_get_info($usuario['senha']);

        if ($informacoesSenha['algo'] !== null && $informacoesSenha['algo'] !== 0) 
            $senhaCorreta = password_verify($senhaDigitada, $usuario['senha']);
        else 
        {
            $senhaCorreta = hash_equals((string) $usuario['senha'], (string) $senhaDigitada);

            // Atualiza a senha antiga para um hash seguro após o primeiro login.
            if ($senhaCorreta) 
            {
                $novaSenhaProtegida = password_hash($senhaDigitada, PASSWORD_DEFAULT);
                $atualizarSenha = $conexao->prepare('UPDATE usuarios SET senha = ? WHERE id = ?');
                $atualizarSenha->bind_param('si', $novaSenhaProtegida, $usuario['id']);
                $atualizarSenha->execute();
            }
        }
    }

    if ($usuario && $senhaCorreta) 
    {
        session_regenerate_id(true);

        $_SESSION['usuario_id'] = (int) $usuario['id'];
        $_SESSION['nome'] = $usuario['nome'];
        $_SESSION['perfil'] = $usuario['perfil'];

        if ($usuario['perfil'] === 'ADMIN') 
            header('Location: /votacao/admin/index.php');
        else 
            header('Location: /votacao/eleicoes_abertas.php');
    
        exit;
    }

    $mensagemErro = 'E-mail ou senha incorretos.';
}

iniciarPagina('Login');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
</head>
<body>
    <div class="card" style="max-width: 430px; margin: 45px auto;">
        <h1>Entrar no sistema</h1>

        <?php if ($mensagemErro !== ''): ?>
            <p class="msg erro"><?= escapar($mensagemErro) ?></p>
        <?php endif; ?>

        <form method="post" action="">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required>

            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" required>

            <button type="submit">Entrar</button>
        </form>

        <p class="muted">Sistema acadêmico de votação eletrônica.</p>
    </div>
    <?php finalizarPagina(); ?>
</body>
</html>

