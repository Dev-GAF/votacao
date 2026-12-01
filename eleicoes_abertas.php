<?php
require_once __DIR__ . '/includes/funcoes.php';
exigirEleitor();

$usuarioId = (int) $_SESSION['usuario_id'];

// Lista somente eleições abertas e informa se o eleitor já compareceu.
$consultaEleicoes = $conexao->prepare(
    "SELECT
        eleicoes.id,
        eleicoes.titulo,
        eleicoes.cargo,
        EXISTS (
            SELECT 1
            FROM comparecimentos
            WHERE comparecimentos.eleicao_id = eleicoes.id
              AND comparecimentos.usuario_id = ?
        ) AS ja_votou
     FROM eleicoes
     WHERE eleicoes.situacao = 'ABERTA'
     ORDER BY eleicoes.id DESC"
);
$consultaEleicoes->bind_param('i', $usuarioId);
$consultaEleicoes->execute();
$listaEleicoes = $consultaEleicoes->get_result()->fetch_all(MYSQLI_ASSOC);

iniciarPagina('Eleições abertas');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eleições</title>
</head>
<body>
    <h1>Eleições abertas</h1>
    <p>Escolha uma eleição para registrar seu voto.</p>
    <?php exibirMensagem(); ?>

    <?php if (count($listaEleicoes) === 0): ?>
        <div class="card">Não há eleições abertas no momento.</div>
    <?php endif; ?>

    <?php foreach ($listaEleicoes as $eleicao): ?>
        <section class="card">
            <h2><?= escapar($eleicao['titulo']) ?></h2>
            <p><strong>Cargo:</strong> <?= escapar($eleicao['cargo']) ?></p>

            <?php if ((int) $eleicao['ja_votou'] === 1): ?>
                <p class="msg">Você já votou nesta eleição.</p>
                <a class="btn" href="urna.php?eleicao_id=<?= (int) $eleicao['id'] ?>">Consultar urna</a>
            <?php else: ?>
                <a class="btn" href="urna.php?eleicao_id=<?= (int) $eleicao['id'] ?>">Acessar urna</a>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <?php finalizarPagina(); ?>
</body>
</html>

