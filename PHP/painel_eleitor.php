<?php
session_start();

if (!isset($_SESSION['usuario_id']) || ($_SESSION['perfil'] ?? '') !== 'ELEITOR') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/conexao.php';

$usuarioId = (int) $_SESSION['usuario_id'];
$nomeEleitor = $_SESSION['nome'] ?? 'Eleitor';

$sql = '
    SELECT
        e.id,
        e.titulo,
        e.cargo,
        e.situacao,
        c.data_hora AS votou_em
    FROM eleicoes e
    LEFT JOIN comparecimentos c
        ON c.eleicao_id = e.id
        AND c.usuario_id = :usuario_id
    ORDER BY
        FIELD(e.situacao, "ABERTA", "PREPARACAO", "ENCERRADA"),
        e.id DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute([':usuario_id' => $usuarioId]);
$eleicoes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Eleitor — Escolha a Eleição</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f0f0;
            margin: 0;
            padding: 30px 15px;
        }

        .container {
            max-width: 720px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 25px 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.15);
        }

        .topo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
            margin-bottom: 20px;
            gap: 12px;
        }

        .topo h2 {
            margin: 0 0 4px 0;
            font-size: 20px;
        }

        .topo p {
            margin: 0;
            color: #555;
            font-size: 14px;
        }

        .btn-sair {
            background-color: #dc3545;
            color: #fff;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn-sair:hover {
            background-color: #b02a37;
        }

        .card-eleicao {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 16px 18px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .card-eleicao h3 {
            margin: 0 0 6px 0;
            font-size: 17px;
        }

        .cargo {
            margin: 0 0 8px 0;
            color: #555;
            font-size: 14px;
        }

        .status {
            display: inline-block;
            font-size: 12px;
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .status-ABERTA {
            background-color: #d4edda;
            color: #155724;
        }

        .status-PREPARACAO {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-ENCERRADA {
            background-color: #e2e3e5;
            color: #383d41;
        }

        .acao {
            text-align: right;
            min-width: 140px;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-votar {
            background-color: #007bff;
            color: #fff;
        }

        .btn-votar:hover {
            background-color: #0056b3;
        }

        .btn-resultado {
            background-color: #6c757d;
            color: #fff;
        }

        .btn-resultado:hover {
            background-color: #545b62;
        }

        .info-indisponivel {
            font-size: 13px;
            color: #666;
        }

        .ja-votou {
            font-size: 13px;
            font-weight: bold;
            color: #155724;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="topo">
            <div>
                <h2>Escolha a Eleição</h2>
                <p>Olá, <strong><?= htmlspecialchars($nomeEleitor, ENT_QUOTES, 'UTF-8') ?></strong></p>
            </div>
            <a class="btn-sair" href="logout.php">Sair</a>
        </div>

        <?php if (empty($eleicoes)): ?>
            <p>Nenhuma eleição cadastrada no momento.</p>
        <?php else: ?>
            <?php foreach ($eleicoes as $eleicao): ?>
                <?php
                    $id = (int) $eleicao['id'];
                    $situacao = $eleicao['situacao'];
                    $jaVotou = !empty($eleicao['votou_em']);
                ?>
                <div class="card-eleicao">
                    <div>
                        <h3><?= htmlspecialchars($eleicao['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="cargo">Cargo: <?= htmlspecialchars($eleicao['cargo'], ENT_QUOTES, 'UTF-8') ?></p>
                        <span class="status status-<?= htmlspecialchars($situacao, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($situacao, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div class="acao">
                        <?php if ($situacao === 'ABERTA' && !$jaVotou): ?>
                            <a class="btn btn-votar" href="votar.php?eleicao_id=<?= $id ?>">Votar</a>
                        <?php elseif ($situacao === 'ABERTA' && $jaVotou): ?>
                            <span class="ja-votou">Você já votou</span>
                        <?php elseif ($situacao === 'ENCERRADA'): ?>
                            <a class="btn btn-resultado" href="resultado.php?eleicao_id=<?= $id ?>">Ver Resultado</a>
                        <?php else: ?>
                            <span class="info-indisponivel">Aguardando abertura</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</body>
</html>