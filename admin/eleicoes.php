<?php
require_once __DIR__ . '/../includes/funcoes.php';
exigirAdministrador();

if ($_SERVER['REQUEST_METHOD'] === 'POST') 
{
    $acao = $_POST['acao'] ?? '';
    $eleicaoId = (int) ($_POST['eleicao_id'] ?? 0);

    try 
    {
        if ($acao === 'salvar') 
        {
            $titulo = trim($_POST['titulo'] ?? '');
            $cargo = trim($_POST['cargo'] ?? '');

            if ($titulo === '' || $cargo === '') 
                throw new Exception('Preencha o título e o cargo da eleição.');

            if ($eleicaoId > 0) 
            {
                $atualizarEleicao = $conexao->prepare(
                    "UPDATE eleicoes
                     SET titulo = ?, cargo = ?
                     WHERE id = ? AND situacao = 'PREPARACAO'"
                );
                $atualizarEleicao->bind_param('ssi', $titulo, $cargo, $eleicaoId);
                $atualizarEleicao->execute();

                $verificarEleicao = $conexao->prepare(
                    'SELECT situacao FROM eleicoes WHERE id = ?'
                );
                $verificarEleicao->bind_param('i', $eleicaoId);
                $verificarEleicao->execute();
                $eleicaoEncontrada = $verificarEleicao->get_result()->fetch_assoc();

                if (!$eleicaoEncontrada || $eleicaoEncontrada['situacao'] !== 'PREPARACAO') 
                    throw new Exception('Somente eleições em preparação podem ser alteradas.');

            } 
            else 
            {
                $inserirEleicao = $conexao->prepare(
                    "INSERT INTO eleicoes (titulo, cargo, situacao)
                     VALUES (?, ?, 'PREPARACAO')"
                );
                $inserirEleicao->bind_param('ss', $titulo, $cargo);
                $inserirEleicao->execute();
            }

            salvarMensagem('Eleição salva com sucesso.');
        } 
        elseif ($acao === 'excluir') 
        {
            $excluirEleicao = $conexao->prepare(
                "DELETE FROM eleicoes WHERE id = ? AND situacao = 'PREPARACAO'"
            );
            $excluirEleicao->bind_param('i', $eleicaoId);
            $excluirEleicao->execute();

            if ($excluirEleicao->affected_rows === 0) 
                throw new Exception('Somente eleições em preparação podem ser excluídas.');

            salvarMensagem('Eleição excluída com sucesso.');
        } 
        elseif ($acao === 'iniciar') 
        {
            $consultaEleicao = $conexao->prepare(
                'SELECT situacao, zeresima_em FROM eleicoes WHERE id = ?'
            );
            $consultaEleicao->bind_param('i', $eleicaoId);
            $consultaEleicao->execute();
            $eleicao = $consultaEleicao->get_result()->fetch_assoc();

            $consultaCandidatos = $conexao->prepare(
                'SELECT COUNT(*) AS quantidade FROM candidatos WHERE eleicao_id = ?'
            );
            $consultaCandidatos->bind_param('i', $eleicaoId);
            $consultaCandidatos->execute();
            $quantidadeCandidatos = (int) $consultaCandidatos->get_result()->fetch_assoc()['quantidade'];

            $consultaMovimentacoes = $conexao->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM votos WHERE eleicao_id = ?) AS quantidade_votos,
                    (SELECT COUNT(*) FROM comparecimentos WHERE eleicao_id = ?) AS quantidade_comparecimentos'
            );
            $consultaMovimentacoes->bind_param('ii', $eleicaoId, $eleicaoId);
            $consultaMovimentacoes->execute();
            $movimentacoes = $consultaMovimentacoes->get_result()->fetch_assoc();

            $existemVotos = (int) $movimentacoes['quantidade_votos'] > 0;
            $existemComparecimentos = (int) $movimentacoes['quantidade_comparecimentos'] > 0;

            if (
                !$eleicao ||
                $eleicao['situacao'] !== 'PREPARACAO' ||
                empty($eleicao['zeresima_em']) ||
                $existemVotos ||
                $existemComparecimentos ||
                $quantidadeCandidatos < 2
            ) 
            {
                throw new Exception(
                    'Para iniciar, a eleição precisa estar em preparação, ter zerésima emitida, nenhum voto ou comparecimento e pelo menos dois candidatos.'
                );
            }

            $iniciarEleicao = $conexao->prepare(
                "UPDATE eleicoes
                 SET situacao = 'ABERTA', iniciada_em = NOW()
                 WHERE id = ? AND situacao = 'PREPARACAO'"
            );
            $iniciarEleicao->bind_param('i', $eleicaoId);
            $iniciarEleicao->execute();

            salvarMensagem('Votação iniciada.');
        } 
        elseif ($acao === 'encerrar') 
        {
            $encerrarEleicao = $conexao->prepare(
                "UPDATE eleicoes
                 SET situacao = 'ENCERRADA', encerrada_em = NOW()
                 WHERE id = ? AND situacao = 'ABERTA'"
            );
            $encerrarEleicao->bind_param('i', $eleicaoId);
            $encerrarEleicao->execute();

            if ($encerrarEleicao->affected_rows === 0) 
                throw new Exception('Não foi possível encerrar esta eleição. Verifique a situação atual.');

            salvarMensagem('Votação encerrada. O boletim já está disponível.');
        }
    } 
    catch (Throwable $erro) 
    {
        salvarMensagem($erro->getMessage(), 'erro');
    }

    header('Location: eleicoes.php');
    exit;
}

$eleicaoEmEdicao = null;

if (isset($_GET['editar'])) 
{
    $eleicaoId = (int) $_GET['editar'];
    $consultaEleicao = $conexao->prepare(
        "SELECT id, titulo, cargo FROM eleicoes
         WHERE id = ? AND situacao = 'PREPARACAO'"
    );
    $consultaEleicao->bind_param('i', $eleicaoId);
    $consultaEleicao->execute();
    $eleicaoEmEdicao = $consultaEleicao->get_result()->fetch_assoc();
}

$listaEleicoes = $conexao->query(
    'SELECT id, titulo, cargo, situacao, zeresima_em FROM eleicoes ORDER BY id DESC'
)->fetch_all(MYSQLI_ASSOC);

iniciarPagina('Gerenciar eleições');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eleições</title>
</head>
<body>
    <h1>Gerenciar eleições</h1>
    <?php exibirMensagem(); ?>

    <section class="card">
        <h2><?= $eleicaoEmEdicao ? 'Editar eleição' : 'Cadastrar eleição' ?></h2>
        <form method="post" action="eleicoes.php">
            <input type="hidden" name="acao" value="salvar">
            <input type="hidden" name="eleicao_id" value="<?= (int) ($eleicaoEmEdicao['id'] ?? 0) ?>">

            <label for="titulo">Título da eleição</label>
            <input type="text" id="titulo" name="titulo" required value="<?= escapar($eleicaoEmEdicao['titulo'] ?? '') ?>">

            <label for="cargo">Cargo em disputa</label>
            <input type="text" id="cargo" name="cargo" required value="<?= escapar($eleicaoEmEdicao['cargo'] ?? '') ?>">

            <button type="submit">Salvar eleição</button>
            <?php if ($eleicaoEmEdicao): ?>
                <a class="btn" href="eleicoes.php">Cancelar edição</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="card wrap">
        <h2>Eleições cadastradas</h2>
        <table>
            <tr>
                <th>Eleição</th>
                <th>Situação</th>
                <th>Ações</th>
            </tr>
            <?php foreach ($listaEleicoes as $eleicao): ?>
                <tr>
                    <td>
                        <strong><?= escapar($eleicao['titulo']) ?></strong><br>
                        <?= escapar($eleicao['cargo']) ?>
                    </td>
                    <td><?= escapar($eleicao['situacao']) ?></td>
                    <td>
                        <?php if ($eleicao['situacao'] === 'PREPARACAO'): ?>
                            <a href="?editar=<?= (int) $eleicao['id'] ?>">Editar</a> |
                            <a href="candidatos.php?eleicao_id=<?= (int) $eleicao['id'] ?>">Candidatos</a> |
                            <a href="../zeresima.php?eleicao_id=<?= (int) $eleicao['id'] ?>">Zerésima</a>

                            <form class="inline" method="post" action="eleicoes.php">
                                <input type="hidden" name="acao" value="iniciar">
                                <input type="hidden" name="eleicao_id" value="<?= (int) $eleicao['id'] ?>">
                                <button class="green" type="submit">Iniciar votação</button>
                            </form>

                            <form class="inline" method="post" action="eleicoes.php" onsubmit="return confirm('Deseja excluir esta eleição?');">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="eleicao_id" value="<?= (int) $eleicao['id'] ?>">
                                <button class="danger" type="submit">Excluir</button>
                            </form>
                        <?php elseif ($eleicao['situacao'] === 'ABERTA'): ?>
                            <form method="post" action="eleicoes.php" onsubmit="return confirm('Deseja encerrar a votação?');">
                                <input type="hidden" name="acao" value="encerrar">
                                <input type="hidden" name="eleicao_id" value="<?= (int) $eleicao['id'] ?>">
                                <button class="danger" type="submit">Encerrar votação</button>
                            </form>
                        <?php else: ?>
                            <a href="../resultado.php?eleicao_id=<?= (int) $eleicao['id'] ?>">Ver boletim</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </section>

    <a href="index.php">Voltar ao painel</a>
    <?php finalizarPagina(); ?>
</body>
</html>

