<?php
require_once __DIR__ . '/../includes/funcoes.php';
exigirAdministrador();

// Salva ou exclui um usuário quando o formulário é enviado.
if ($_SERVER['REQUEST_METHOD'] === 'POST') 
{
    $acao = $_POST['acao'] ?? '';
    $usuarioId = (int) ($_POST['usuario_id'] ?? 0);

    try 
    {
        if ($acao === 'salvar') 
        {
            $nome = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $perfil = $_POST['perfil'] ?? 'ELEITOR';
            $senha = $_POST['senha'] ?? '';

            if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) 
                throw new Exception('Informe um nome e um e-mail válido.');

            if (!in_array($perfil, ['ADMIN', 'ELEITOR'], true)) 
                throw new Exception('O perfil selecionado é inválido.');

            if ($usuarioId > 0) 
            {
                if ($senha !== '') 
                {
                    $senhaProtegida = password_hash($senha, PASSWORD_DEFAULT);
                    $salvarUsuario = $conexao->prepare(
                        'UPDATE usuarios SET nome = ?, email = ?, perfil = ?, senha = ? WHERE id = ?'
                    );
                    $salvarUsuario->bind_param(
                        'ssssi',
                        $nome,
                        $email,
                        $perfil,
                        $senhaProtegida,
                        $usuarioId
                    );
                } 
                else 
                {
                    $salvarUsuario = $conexao->prepare(
                        'UPDATE usuarios SET nome = ?, email = ?, perfil = ? WHERE id = ?'
                    );
                    $salvarUsuario->bind_param('sssi', $nome, $email, $perfil, $usuarioId);
                }
            } 
            else 
            {
                if ($senha === '') 
                    throw new Exception('Informe uma senha para o novo usuário.');

                $senhaProtegida = password_hash($senha, PASSWORD_DEFAULT);
                $salvarUsuario = $conexao->prepare(
                    'INSERT INTO usuarios (nome, email, senha, perfil) VALUES (?, ?, ?, ?)'
                );
                $salvarUsuario->bind_param('ssss', $nome, $email, $senhaProtegida, $perfil);
            }

            $salvarUsuario->execute();
            salvarMensagem('Usuário salvo com sucesso.');
        } 
        elseif ($acao === 'excluir') 
        {
            if ($usuarioId === (int) $_SESSION['usuario_id']) 
                throw new Exception('Você não pode excluir o usuário que está conectado.');

            $excluirUsuario = $conexao->prepare('DELETE FROM usuarios WHERE id = ?');
            $excluirUsuario->bind_param('i', $usuarioId);
            $excluirUsuario->execute();

            salvarMensagem('Usuário excluído com sucesso.');
        }
    } 
    catch (Throwable $erro) 
    {
        if ($erro instanceof mysqli_sql_exception && $erro->getCode() === 1062) 
            salvarMensagem('Este e-mail já está cadastrado.', 'erro');
        elseif ($erro instanceof mysqli_sql_exception && $erro->getCode() === 1451) 
            salvarMensagem('Este eleitor já possui comparecimento registrado e não pode ser excluído.', 'erro');
        else 
            salvarMensagem($erro->getMessage(), 'erro');
    }

    header('Location: usuarios.php');
    exit;
}

// Busca os dados do usuário que será editado.
$usuarioEmEdicao = null;

if (isset($_GET['editar'])) 
{
    $usuarioId = (int) $_GET['editar'];
    $consultaUsuario = $conexao->prepare(
        'SELECT id, nome, email, perfil FROM usuarios WHERE id = ?'
    );
    $consultaUsuario->bind_param('i', $usuarioId);
    $consultaUsuario->execute();
    $usuarioEmEdicao = $consultaUsuario->get_result()->fetch_assoc();
}

$listaUsuarios = $conexao->query(
    'SELECT id, nome, email, perfil FROM usuarios ORDER BY nome'
)->fetch_all(MYSQLI_ASSOC);

iniciarPagina('Gerenciar usuários');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuários</title>
</head>
<body>
    <h1>Gerenciar usuários</h1>
    <?php exibirMensagem(); ?>

    <section class="card">
        <h2><?= $usuarioEmEdicao ? 'Editar usuário' : 'Cadastrar usuário' ?></h2>

        <form method="post" action="usuarios.php">
            <input type="hidden" name="acao" value="salvar">
            <input type="hidden" name="usuario_id" value="<?= (int) ($usuarioEmEdicao['id'] ?? 0) ?>">

            <label for="nome">Nome</label>
            <input type="text" id="nome" name="nome" required value="<?= escapar($usuarioEmEdicao['nome'] ?? '') ?>">

            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required value="<?= escapar($usuarioEmEdicao['email'] ?? '') ?>">

            <label for="senha">Senha <?= $usuarioEmEdicao ? '(deixe vazia para manter a atual)' : '' ?></label>
            <input type="password" id="senha" name="senha" <?= $usuarioEmEdicao ? '' : 'required' ?>>

            <label for="perfil">Perfil</label>
            <select id="perfil" name="perfil" required>
                <option value="ELEITOR" <?= ($usuarioEmEdicao['perfil'] ?? 'ELEITOR') === 'ELEITOR' ? 'selected' : '' ?>>Eleitor</option>
                <option value="ADMIN" <?= ($usuarioEmEdicao['perfil'] ?? '') === 'ADMIN' ? 'selected' : '' ?>>Administrador</option>
            </select>

            <button type="submit">Salvar usuário</button>
            <?php if ($usuarioEmEdicao): ?>
                <a class="btn" href="usuarios.php">Cancelar edição</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="card wrap">
        <h2>Usuários cadastrados</h2>
        <table>
            <tr>
                <th>Nome</th>
                <th>E-mail</th>
                <th>Perfil</th>
                <th>Ações</th>
            </tr>
            <?php foreach ($listaUsuarios as $usuario): ?>
                <tr>
                    <td><?= escapar($usuario['nome']) ?></td>
                    <td><?= escapar($usuario['email']) ?></td>
                    <td><?= escapar($usuario['perfil']) ?></td>
                    <td>
                        <a href="?editar=<?= (int) $usuario['id'] ?>">Editar</a>
                        <form class="inline" method="post" action="usuarios.php" onsubmit="return confirm('Deseja realmente excluir este usuário?');">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="usuario_id" value="<?= (int) $usuario['id'] ?>">
                            <button class="danger" type="submit">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </section>

    <a href="index.php">Voltar ao painel</a>
    <?php finalizarPagina(); ?>
</body>
</html>

