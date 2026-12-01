<?php
require_once __DIR__ . '/includes/funcoes.php';
exigirAdministrador();

$eleicaoId = (int) ($_GET['eleicao_id'] ?? $_POST['eleicao_id'] ?? 0);

$consultaEleicao = $conexao->prepare('SELECT id, titulo, cargo, situacao, zeresima_em FROM eleicoes WHERE id = ?');
$consultaEleicao->bind_param('i', $eleicaoId);
$consultaEleicao->execute();
$eleicao = $consultaEleicao->get_result()->fetch_assoc();

if (!$eleicao) 
{
    http_response_code(404);
    exit('Eleição não encontrada.');
}

// Emite a zerésima somente quando a eleição ainda está em preparação e sem movimentação.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['emitir_zeresima'])) 
{
    try 
    {
        if ($eleicao['situacao'] !== 'PREPARACAO') 
            throw new Exception('A zerésima só pode ser emitida durante a preparação.');

        $consultaTotais = $conexao->prepare(
            'SELECT
                (SELECT COUNT(*) FROM votos WHERE eleicao_id = ?) AS quantidade_votos,
                (SELECT COUNT(*) FROM comparecimentos WHERE eleicao_id = ?) AS quantidade_comparecimentos'
        );
        $consultaTotais->bind_param('ii', $eleicaoId, $eleicaoId);
        $consultaTotais->execute();
        $totais = $consultaTotais->get_result()->fetch_assoc();

        if ((int) $totais['quantidade_votos'] !== 0 || (int) $totais['quantidade_comparecimentos'] !== 0) 
            throw new Exception('A eleição possui votos ou comparecimentos. A zerésima não pode ser considerada apta.');

        $registrarEmissao = $conexao->prepare(
            "UPDATE eleicoes
             SET zeresima_em = NOW()
             WHERE id = ? AND situacao = 'PREPARACAO'"
        );
        $registrarEmissao->bind_param('i', $eleicaoId);
        $registrarEmissao->execute();

        salvarMensagem('Zerésima emitida. A urna está apta para iniciar.');
    } 
    catch (Throwable $erro) 
    {
        salvarMensagem($erro->getMessage(), 'erro');
    }

    header('Location: zeresima.php?eleicao_id=' . $eleicaoId);
    exit;
}

// LEFT JOIN mantém os candidatos na lista mesmo que tenham zero votos.
$consultaVotosCandidatos = $conexao->prepare(
    "SELECT
        candidatos.numero,
        candidatos.nome,
        candidatos.chapa,
        COUNT(votos.id) AS quantidade_votos
     FROM candidatos
     LEFT JOIN votos
        ON votos.candidato_id = candidatos.id
       AND votos.eleicao_id = candidatos.eleicao_id
       AND votos.tipo = 'NOMINAL'
     WHERE candidatos.eleicao_id = ?
     GROUP BY candidatos.id, candidatos.numero, candidatos.nome, candidatos.chapa
     ORDER BY candidatos.numero"
);
$consultaVotosCandidatos->bind_param('i', $eleicaoId);
$consultaVotosCandidatos->execute();
$listaCandidatos = $consultaVotosCandidatos->get_result()->fetch_all(MYSQLI_ASSOC);

$consultaTotais = $conexao->prepare(
    "SELECT
        (SELECT COUNT(*) FROM votos WHERE eleicao_id = ? AND tipo = 'BRANCO') AS votos_brancos,
        (SELECT COUNT(*) FROM votos WHERE eleicao_id = ? AND tipo = 'NULO') AS votos_nulos,
        (SELECT COUNT(*) FROM votos WHERE eleicao_id = ?) AS total_votos,
        (SELECT COUNT(*) FROM comparecimentos WHERE eleicao_id = ?) AS total_comparecimentos"
);
$consultaTotais->bind_param('iiii', $eleicaoId, $eleicaoId, $eleicaoId, $eleicaoId);
$consultaTotais->execute();
$totais = $consultaTotais->get_result()->fetch_assoc();

$quantidadeVotos = (int) $totais['total_votos'];
$quantidadeComparecimentos = (int) $totais['total_comparecimentos'];
$zeresimaApta = $quantidadeVotos === 0 && $quantidadeComparecimentos === 0;

iniciarPagina('Zerésima');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zerésima</title>
</head>
<body>
    <section class="card">
        <a href="admin/eleicoes.php">Voltar às eleições</a>
        <?php exibirMensagem(); ?>

        <h1>ZERÉSIMA</h1>
        <h2><?= escapar($eleicao['titulo']) ?></h2>
        <p><strong>Cargo:</strong> <?= escapar($eleicao['cargo']) ?></p>
        <p><strong>Situação:</strong> <?= escapar($eleicao['situacao']) ?></p>
        <p><strong>Emissão registrada:</strong> <?= escapar(formatarDataBrasileira($eleicao['zeresima_em'])) ?></p>

        <h2>Votos por candidato</h2>
        <div class="wrap">
            <table>
                <tr>
                    <th>Número</th>
                    <th>Candidato</th>
                    <th>Chapa</th>
                    <th>Votos</th>
                </tr>
                <?php foreach ($listaCandidatos as $candidato): ?>
                    <tr>
                        <td><?= escapar($candidato['numero']) ?></td>
                        <td><?= escapar($candidato['nome']) ?></td>
                        <td><?= escapar($candidato['chapa']) ?></td>
                        <td><?= (int) $candidato['quantidade_votos'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <h2>Totais da urna</h2>
        <p>Votos brancos: <strong><?= (int) $totais['votos_brancos'] ?></strong></p>
        <p>Votos nulos: <strong><?= (int) $totais['votos_nulos'] ?></strong></p>
        <p>Total de votos: <strong><?= $quantidadeVotos ?></strong></p>
        <p>Comparecimentos: <strong><?= $quantidadeComparecimentos ?></strong></p>

        <?php if ($zeresimaApta): ?>
            <p class="msg">APTA — todos os votos e comparecimentos estão zerados.</p>
        <?php else: ?>
            <p class="msg erro">ATENÇÃO — foram encontrados votos ou comparecimentos. A urna não está apta.</p>
        <?php endif; ?>

        <?php if ($zeresimaApta && $eleicao['situacao'] === 'PREPARACAO' && empty($eleicao['zeresima_em'])): ?>
            <form method="post" action="zeresima.php">
                <input type="hidden" name="eleicao_id" value="<?= $eleicaoId ?>">
                <button class="green" type="submit" name="emitir_zeresima" value="1">Emitir zerésima</button>
            </form>
        <?php endif; ?>

        <button type="button" onclick="window.print()">Imprimir zerésima</button>
    </section>
    <?php finalizarPagina(); ?>
</body>
</html>

