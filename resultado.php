<?php
require_once __DIR__ . '/includes/funcoes.php';
exigirAdministrador();

$eleicaoId = (int) ($_GET['eleicao_id'] ?? 0);

$consultaEleicao = $conexao->prepare('SELECT id, titulo, cargo, situacao, encerrada_em FROM eleicoes WHERE id = ?');
$consultaEleicao->bind_param('i', $eleicaoId);
$consultaEleicao->execute();
$eleicao = $consultaEleicao->get_result()->fetch_assoc();

if (!$eleicao || $eleicao['situacao'] !== 'ENCERRADA') 
{
    http_response_code(403);
    exit('O resultado só pode ser consultado depois do encerramento da eleição.');
}

// LEFT JOIN inclui também candidatos que receberam zero votos.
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
     ORDER BY quantidade_votos DESC, candidatos.numero"
);
$consultaVotosCandidatos->bind_param('i', $eleicaoId);
$consultaVotosCandidatos->execute();
$listaCandidatos = $consultaVotosCandidatos->get_result()->fetch_all(MYSQLI_ASSOC);

// Soma os três tipos de voto registrados na eleição.
$consultaTotaisVotos = $conexao->prepare(
    "SELECT
        SUM(tipo = 'NOMINAL') AS votos_nominais,
        SUM(tipo = 'BRANCO') AS votos_brancos,
        SUM(tipo = 'NULO') AS votos_nulos,
        COUNT(*) AS total_votos
     FROM votos
     WHERE eleicao_id = ?"
);
$consultaTotaisVotos->bind_param('i', $eleicaoId);
$consultaTotaisVotos->execute();
$totaisVotos = $consultaTotaisVotos->get_result()->fetch_assoc();

$votosNominais = (int) ($totaisVotos['votos_nominais'] ?? 0);
$votosBrancos = (int) ($totaisVotos['votos_brancos'] ?? 0);
$votosNulos = (int) ($totaisVotos['votos_nulos'] ?? 0);
$totalVotos = (int) ($totaisVotos['total_votos'] ?? 0);

// Quantidade de eleitores aptos cadastrados no sistema.
$resultadoAptos = $conexao->query("SELECT COUNT(*) AS quantidade FROM usuarios WHERE perfil = 'ELEITOR'")->fetch_assoc();
$eleitoresAptos = (int) $resultadoAptos['quantidade'];

$consultaComparecimentos = $conexao->prepare('SELECT COUNT(*) AS quantidade FROM comparecimentos WHERE eleicao_id = ?');
$consultaComparecimentos->bind_param('i', $eleicaoId);
$consultaComparecimentos->execute();
$eleitoresCompareceram = (int) $consultaComparecimentos->get_result()->fetch_assoc()['quantidade'];

$abstencoes = $eleitoresAptos - $eleitoresCompareceram;
$provaBoletimCorreta = $totalVotos === $eleitoresCompareceram;

// Identifica o candidato mais votado ou uma situação de empate.
$maiorQuantidadeVotos = -1;
$listaMaisVotados = [];

foreach ($listaCandidatos as $candidato) {
    $quantidadeVotosCandidato = (int) $candidato['quantidade_votos'];

    if ($quantidadeVotosCandidato > $maiorQuantidadeVotos) 
    {
        $maiorQuantidadeVotos = $quantidadeVotosCandidato;
        $listaMaisVotados = [$candidato];
    } 
    elseif ($quantidadeVotosCandidato === $maiorQuantidadeVotos) 
    {
        $listaMaisVotados[] = $candidato;
    }
}

$houveEmpate = count($listaMaisVotados) > 1;

iniciarPagina('Boletim de urna');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado</title>
</head>
<body>
    <section class="card">
        <a href="admin/eleicoes.php">Voltar às eleições</a>

        <h1>BOLETIM DE URNA</h1>
        <h2><?= escapar($eleicao['titulo']) ?></h2>
        <p><strong>Cargo:</strong> <?= escapar($eleicao['cargo']) ?></p>
        <p><strong>Encerrada em:</strong> <?= escapar(formatarDataBrasileira($eleicao['encerrada_em'])) ?></p>

        <h2>Comparecimento</h2>
        <p>Eleitores aptos: <strong><?= $eleitoresAptos ?></strong></p>
        <p>Compareceram: <strong><?= $eleitoresCompareceram ?></strong></p>
        <p>Abstenções: <strong><?= $abstencoes ?></strong></p>

        <h2>Votos por candidato</h2>
        <div class="wrap">
            <table>
                <tr>
                    <th>Número</th>
                    <th>Candidato</th>
                    <th>Chapa</th>
                    <th>Votos</th>
                    <th>Percentual dos válidos</th>
                </tr>
                <?php foreach ($listaCandidatos as $candidato): ?>
                    <?php
                        $quantidadeVotosCandidato = (int) $candidato['quantidade_votos'];
                        $percentualVotosValidos = $votosNominais > 0
                            ? ($quantidadeVotosCandidato / $votosNominais) * 100
                            : 0;
                    ?>
                    <tr>
                        <td><?= escapar($candidato['numero']) ?></td>
                        <td><?= escapar($candidato['nome']) ?></td>
                        <td><?= escapar($candidato['chapa']) ?></td>
                        <td><?= $quantidadeVotosCandidato ?></td>
                        <td><?= number_format($percentualVotosValidos, 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <h2>Totalização</h2>
        <p>Votos nominais: <strong><?= $votosNominais ?></strong></p>
        <p>Votos brancos: <strong><?= $votosBrancos ?></strong></p>
        <p>Votos nulos: <strong><?= $votosNulos ?></strong></p>
        <p>Total apurado: <strong><?= $totalVotos ?></strong></p>

        <?php if (!$provaBoletimCorreta): ?>
            <p class="msg erro">
                Inconsistência: o total de votos não corresponde ao número de comparecimentos.
            </p>
        <?php elseif (count($listaCandidatos) === 0): ?>
            <p class="msg erro">Não há candidatos cadastrados nesta eleição.</p>
        <?php elseif ($houveEmpate): ?>
            <p class="msg erro">
                Empate com <?= $maiorQuantidadeVotos ?> voto(s) entre:
                <?php foreach ($listaMaisVotados as $candidatoEmpatado): ?>
                    <?= escapar($candidatoEmpatado['nome']) ?>
                <?php endforeach; ?>
            </p>
        <?php else: ?>
            <p class="msg">
                Eleito: <strong><?= escapar($listaMaisVotados[0]['nome']) ?></strong>
                — <?= $maiorQuantidadeVotos ?> voto(s).
            </p>
        <?php endif; ?>

        <button type="button" onclick="window.print()">Imprimir boletim</button>
    </section>
    <?php finalizarPagina(); ?>
</body>
</html>

