<?php
require_once __DIR__ . '/../includes/funcoes.php';
exigirAdministrador();

$eleicaoId = (int) ($_GET['eleicao_id'] ?? $_POST['eleicao_id'] ?? 0);

$consultaEleicao = $conexao->prepare('SELECT id, titulo, cargo, situacao FROM eleicoes WHERE id = ?');
$consultaEleicao->bind_param('i', $eleicaoId);
$consultaEleicao->execute();
$eleicao = $consultaEleicao->get_result()->fetch_assoc();

if (!$eleicao) 
{
    http_response_code(404);
    exit('Eleição não encontrada.');
}

if ($eleicao['situacao'] !== 'PREPARACAO') 
{
    http_response_code(403);
    exit('Os candidatos só podem ser alterados durante a preparação.');
}

// Recebe o formulário de cadastro, edição ou exclusão.
if ($_SERVER['REQUEST_METHOD'] === 'POST') 
{
    $acao = $_POST['acao'] ?? '';
    $candidatoId = (int) ($_POST['candidato_id'] ?? 0);

    try 
    {
        if ($acao === 'salvar') 
        {
            $numeroDigitado = trim($_POST['numero'] ?? '');
            $nome = trim($_POST['nome'] ?? '');
            $chapa = trim($_POST['chapa'] ?? '');
            $foto = '';

            if ($candidatoId > 0) 
            {
                $consultarFotoAtual = $conexao->prepare('SELECT foto FROM candidatos WHERE id = ? AND eleicao_id = ?');
                $consultarFotoAtual->bind_param('ii', $candidatoId, $eleicaoId);
                $consultarFotoAtual->execute();
                $candidatoAtual = $consultarFotoAtual->get_result()->fetch_assoc();

                if (!$candidatoAtual) 
                    throw new Exception('Candidato não encontrado nesta eleição.');

                $foto = $candidatoAtual['foto'] ?? '';
            }

            if (!preg_match('/^(1[0-9]|[2-8][0-9]|9[0-9])$/', $numeroDigitado)) 
                throw new Exception('O número do candidato deve ter dois dígitos, entre 10 e 99.');

            if ($nome === '' || $chapa === '') 
                throw new Exception('Preencha o nome do candidato e o nome da chapa.');

            // Permite remover uma foto que já estava cadastrada.
            if (isset($_POST['remover_foto'])) 
                $foto = '';

            // Se o formulário recebeu uma nova imagem, valida e salva o arquivo.
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) 
            {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) 
                    throw new Exception('Ocorreu um erro ao enviar a foto.');

                if ($_FILES['foto']['size'] > 2 * 1024 * 1024) 
                    throw new Exception('A foto deve ter no máximo 2 MB.');

                $informacoesImagem = getimagesize($_FILES['foto']['tmp_name']);

                if ($informacoesImagem === false) 
                    throw new Exception('O arquivo enviado não é uma imagem válida.');

                $tiposPermitidos = [
                    IMAGETYPE_JPEG => 'jpg',
                    IMAGETYPE_PNG => 'png',
                    IMAGETYPE_WEBP => 'webp'
                ];

                $tipoImagem = $informacoesImagem[2];

                if (!isset($tiposPermitidos[$tipoImagem])) 
                    throw new Exception('Use uma imagem JPG, PNG ou WEBP.');

                $extensao = $tiposPermitidos[$tipoImagem];
                $nomeArquivo = 'candidato_' . uniqid('', true) . '.' . $extensao;
                $pastaFotos = __DIR__ . '/../fotos/';
                $caminhoCompleto = $pastaFotos . $nomeArquivo;

                if (!move_uploaded_file($_FILES['foto']['tmp_name'], $caminhoCompleto)) 
                    throw new Exception('Não foi possível salvar a foto no servidor.');

                $foto = 'fotos/' . $nomeArquivo;
            }

            $numeroCandidato = (int) $numeroDigitado;

            if ($candidatoId > 0) 
            {
                $salvarCandidato = $conexao->prepare(
                    'UPDATE candidatos
                     SET numero = ?, nome = ?, chapa = ?, foto = ?
                     WHERE id = ? AND eleicao_id = ?'
                );
                $salvarCandidato->bind_param(
                    'isssii',
                    $numeroCandidato,
                    $nome,
                    $chapa,
                    $foto,
                    $candidatoId,
                    $eleicaoId
                );
            } 
            else 
            {
                $salvarCandidato = $conexao->prepare(
                    'INSERT INTO candidatos (numero, nome, chapa, foto, eleicao_id)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $salvarCandidato->bind_param(
                    'isssi',
                    $numeroCandidato,
                    $nome,
                    $chapa,
                    $foto,
                    $eleicaoId
                );
            }

            $salvarCandidato->execute();
            salvarMensagem('Candidato salvo com sucesso.');
        } 
        elseif ($acao === 'excluir') 
        {
            $excluirCandidato = $conexao->prepare('DELETE FROM candidatos WHERE id = ? AND eleicao_id = ?');
            $excluirCandidato->bind_param('ii', $candidatoId, $eleicaoId);
            $excluirCandidato->execute();

            salvarMensagem('Candidato excluído com sucesso.');
        }
    } 
    catch (Throwable $erro) 
    {
        if ($erro instanceof mysqli_sql_exception && $erro->getCode() === 1062) 
            salvarMensagem('Este número já está sendo usado nesta eleição.', 'erro');
        elseif ($erro instanceof mysqli_sql_exception && $erro->getCode() === 1451) 
            salvarMensagem('Não é possível excluir este candidato porque ele já recebeu voto.', 'erro');
        else 
            salvarMensagem($erro->getMessage(), 'erro');
    }

    header('Location: candidatos.php?eleicao_id=' . $eleicaoId);
    exit;
}

// Carrega os dados do candidato selecionado para edição.
$candidatoEmEdicao = null;

if (isset($_GET['editar'])) 
{
    $candidatoId = (int) $_GET['editar'];
    $consultaCandidato = $conexao->prepare(
        'SELECT id, numero, nome, chapa, foto
         FROM candidatos
         WHERE id = ? AND eleicao_id = ?'
    );
    $consultaCandidato->bind_param('ii', $candidatoId, $eleicaoId);
    $consultaCandidato->execute();
    $candidatoEmEdicao = $consultaCandidato->get_result()->fetch_assoc();
}

$consultaListaCandidatos = $conexao->prepare(
    'SELECT id, numero, nome, chapa, foto
     FROM candidatos
     WHERE eleicao_id = ?
     ORDER BY numero'
);
$consultaListaCandidatos->bind_param('i', $eleicaoId);
$consultaListaCandidatos->execute();
$listaCandidatos = $consultaListaCandidatos->get_result()->fetch_all(MYSQLI_ASSOC);

iniciarPagina('Gerenciar candidatos');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidatos</title>
</head>
<body>
    <h1>Gerenciar candidatos</h1>
    <p><strong>Eleição:</strong> <?= escapar($eleicao['titulo']) ?></p>
    <?php exibirMensagem(); ?>

    <section class="card">
        <h2><?= $candidatoEmEdicao ? 'Editar candidato' : 'Cadastrar candidato' ?></h2>

        <form method="post" action="candidatos.php" enctype="multipart/form-data">
            <input type="hidden" name="acao" value="salvar">
            <input type="hidden" name="eleicao_id" value="<?= $eleicaoId ?>">
            <input type="hidden" name="candidato_id" value="<?= (int) ($candidatoEmEdicao['id'] ?? 0) ?>">
            <input type="hidden" name="foto_atual" value="<?= escapar($candidatoEmEdicao['foto'] ?? '') ?>">

            <label for="numero">Número (10 a 99)</label>
            <input
                type="text"
                id="numero"
                name="numero"
                required
                minlength="2"
                maxlength="2"
                pattern="[0-9]{2}"
                value="<?= escapar($candidatoEmEdicao['numero'] ?? '') ?>"
            >

            <label for="nome">Nome do candidato</label>
            <input type="text" id="nome" name="nome" required value="<?= escapar($candidatoEmEdicao['nome'] ?? '') ?>">

            <label for="chapa">Nome da chapa</label>
            <input type="text" id="chapa" name="chapa" required value="<?= escapar($candidatoEmEdicao['chapa'] ?? '') ?>">

            <label for="foto">Foto do candidato (JPG, PNG ou WEBP, até 2 MB)</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">

            <?php if (!empty($candidatoEmEdicao['foto'])): ?>
                <p>Foto atual:</p>
                <img src="/votacao/<?= escapar($candidatoEmEdicao['foto']) ?>" alt="Foto atual do candidato" style="width: 100px; height: 100px; object-fit: cover;">
                <label>
                    <input type="checkbox" name="remover_foto" value="1" style="width: auto;">
                    Remover foto atual
                </label>
            <?php endif; ?>

            <button type="submit">Salvar candidato</button>
            <?php if ($candidatoEmEdicao): ?>
                <a class="btn" href="candidatos.php?eleicao_id=<?= $eleicaoId ?>">Cancelar edição</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="card wrap">
        <h2>Candidatos cadastrados</h2>
        <table>
            <tr>
                <th>Foto</th>
                <th>Número</th>
                <th>Nome</th>
                <th>Chapa</th>
                <th>Ações</th>
            </tr>
            <?php foreach ($listaCandidatos as $candidato): ?>
                <tr>
                    <td>
                        <?php if (!empty($candidato['foto'])): ?>
                            <img src="/votacao/<?= escapar($candidato['foto']) ?>" alt="Foto de <?= escapar($candidato['nome']) ?>" style="width: 55px; height: 55px; object-fit: cover;">
                        <?php else: ?>
                            Sem foto
                        <?php endif; ?>
                    </td>
                    <td><?= escapar($candidato['numero']) ?></td>
                    <td><?= escapar($candidato['nome']) ?></td>
                    <td><?= escapar($candidato['chapa']) ?></td>
                    <td>
                        <a href="?eleicao_id=<?= $eleicaoId ?>&editar=<?= (int) $candidato['id'] ?>">Editar</a>
                        <form class="inline" method="post" action="candidatos.php" onsubmit="return confirm('Deseja excluir este candidato?');">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="eleicao_id" value="<?= $eleicaoId ?>">
                            <input type="hidden" name="candidato_id" value="<?= (int) $candidato['id'] ?>">
                            <button class="danger" type="submit">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </section>

    <a href="eleicoes.php">Voltar às eleições</a>
    <?php finalizarPagina(); ?>
</body>
</html>
