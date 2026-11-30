<?php
require_once __DIR__ . '/includes/funcoes.php';
exigirEleitor();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: eleicoes_abertas.php');
    exit;
}

$eleicaoId = (int) ($_POST['eleicao_id'] ?? 0);
$votoDigitado = strtoupper(trim($_POST['voto'] ?? ''));
$usuarioId = (int) $_SESSION['usuario_id'];
$transacaoIniciada = false;

try {
    // A transação impede que comparecimento e voto sejam gravados separadamente.
    $conexao->begin_transaction();
    $transacaoIniciada = true;

    // Bloqueia a linha da eleição durante o registro do voto.
    $consultaEleicao = $conexao->prepare(
        'SELECT id, situacao FROM eleicoes WHERE id = ? FOR UPDATE'
    );
    $consultaEleicao->bind_param('i', $eleicaoId);
    $consultaEleicao->execute();
    $eleicao = $consultaEleicao->get_result()->fetch_assoc();

    if (!$eleicao || $eleicao['situacao'] !== 'ABERTA') {
        throw new Exception('Esta eleição não está aberta para votação.');
    }

    // Confere novamente se o eleitor já votou nesta eleição.
    $consultaComparecimento = $conexao->prepare(
        'SELECT id FROM comparecimentos WHERE eleicao_id = ? AND usuario_id = ?'
    );
    $consultaComparecimento->bind_param('ii', $eleicaoId, $usuarioId);
    $consultaComparecimento->execute();

    if ($consultaComparecimento->get_result()->fetch_assoc()) {
        throw new Exception('Você já votou nesta eleição.');
    }

    // O PHP decide o tipo de voto. Não confia apenas no que a urna mostrou.
    $tipoVoto = 'NULO';
    $candidatoId = null;

    if ($votoDigitado === 'BRANCO') {
        $tipoVoto = 'BRANCO';
    } elseif (preg_match('/^[0-9]{2}$/', $votoDigitado)) {
        $numeroCandidato = (int) $votoDigitado;

        $consultaCandidato = $conexao->prepare(
            'SELECT id FROM candidatos WHERE eleicao_id = ? AND numero = ?'
        );
        $consultaCandidato->bind_param('ii', $eleicaoId, $numeroCandidato);
        $consultaCandidato->execute();
        $candidatoEncontrado = $consultaCandidato->get_result()->fetch_assoc();

        if ($candidatoEncontrado) {
            $tipoVoto = 'NOMINAL';
            $candidatoId = (int) $candidatoEncontrado['id'];
        }
    }

    // Registra quem compareceu. Esta tabela não informa em quem a pessoa votou.
    $registrarComparecimento = $conexao->prepare(
        'INSERT INTO comparecimentos (eleicao_id, usuario_id, data_hora)
         VALUES (?, ?, NOW())'
    );
    $registrarComparecimento->bind_param('ii', $eleicaoId, $usuarioId);
    $registrarComparecimento->execute();

    // Registra o voto sem guardar o identificador do eleitor.
    if ($tipoVoto === 'NOMINAL') {
        $registrarVoto = $conexao->prepare(
            'INSERT INTO votos (eleicao_id, candidato_id, tipo) VALUES (?, ?, ?)'
        );
        $registrarVoto->bind_param('iis', $eleicaoId, $candidatoId, $tipoVoto);
    } else {
        $registrarVoto = $conexao->prepare(
            'INSERT INTO votos (eleicao_id, candidato_id, tipo) VALUES (?, NULL, ?)'
        );
        $registrarVoto->bind_param('is', $eleicaoId, $tipoVoto);
    }

    $registrarVoto->execute();

    $conexao->commit();
    $transacaoIniciada = false;

    header('Location: urna.php?eleicao_id=' . $eleicaoId . '&registrado=1');
    exit;
} catch (Throwable $erro) {
    if ($transacaoIniciada) {
        $conexao->rollback();
    }

    if ($erro instanceof mysqli_sql_exception && $erro->getCode() === 1062) {
        salvarMensagem('Você já votou nesta eleição.', 'erro');
    } else {
        salvarMensagem($erro->getMessage(), 'erro');
    }

    header('Location: urna.php?eleicao_id=' . $eleicaoId);
    exit;
}
