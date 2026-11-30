<?php
require_once __DIR__ . '/../includes/funcoes.php';
exigirAdministrador();

iniciarPagina('Painel administrativo');
?>
<h1>Painel administrativo</h1>
<?php exibirMensagem(); ?>

<div class="grid">
    <section class="card">
        <h2>Usuários</h2>
        <p>Cadastre eleitores e administradores, altere dados ou consulte os usuários.</p>
        <a class="btn" href="usuarios.php">Gerenciar usuários</a>
    </section>

    <section class="card">
        <h2>Eleições</h2>
        <p>Crie eleições e controle as etapas de preparação, votação e encerramento.</p>
        <a class="btn" href="eleicoes.php">Gerenciar eleições</a>
    </section>

    <section class="card">
        <h2>Candidatos</h2>
        <p>O cadastro de candidatos é feito dentro de cada eleição.</p>
        <a class="btn" href="eleicoes.php">Escolher eleição</a>
    </section>
</div>
<?php finalizarPagina(); ?>
