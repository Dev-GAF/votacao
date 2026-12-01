<?php
session_start();

$mensagem = $_SESSION['erro_login'] ?? '';
unset($_SESSION['erro_login']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Votação — Login</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f0f0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .login {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            width: 300px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }

        h2 {
            text-align: center;
            margin-top: 0;
            user-select: none;
            cursor: default;
        }

        label {
            display: block;
            margin-bottom: 5px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background-color: #0056b3;
        }

        .erro {
            color: #b00020;
            background-color: #fdecea;
            padding: 8px 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }

        .badge-admin {
            display: none;
            font-size: 12px;
            color: #555;
            text-align: center;
            margin-bottom: 12px;
        }

        .badge-admin.ativo {
            display: block;
        }
    </style>
</head>

<body>

    <div class="login">
        <h2 id="titulo-login">Login</h2>
        <div id="aviso-admin" class="badge-admin">Acesso administrativo ativado</div>

        <?php if ($mensagem !== ''): ?>
            <div class="erro"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="PHP/processa_login.php">
            <input type="hidden" id="perfil" name="perfil" value="ELEITOR">

            <label for="email">E-mail:</label>
            <input id="email" type="email" name="email" placeholder="Digite seu e-mail" required>

            <label for="senha">Senha:</label>
            <input id="senha" type="password" name="senha" placeholder="Digite sua senha" required>

            <button type="submit">Entrar</button>
        </form>

    </div>

    <script>
        const tituloLogin = document.getElementById('titulo-login');
        const perfilInput = document.getElementById('perfil');
        const avisoAdmin = document.getElementById('aviso-admin');
        let cliques = 0;

        function alternarModoAdmin() {
            const novoPerfil = perfilInput.value === 'ADMIN' ? 'ELEITOR' : 'ADMIN';
            perfilInput.value = novoPerfil;
            avisoAdmin.classList.toggle('ativo', novoPerfil === 'ADMIN');
            cliques = 0;
        }

        tituloLogin.addEventListener('click', () => {
            cliques += 1;
            if (cliques >= 5) {
                alternarModoAdmin();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.ctrlKey && event.altKey && event.key.toLowerCase() === 'a') {
                event.preventDefault();
                alternarModoAdmin();
            }
        });
    </script>

</body>
</html>