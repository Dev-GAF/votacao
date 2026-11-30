<?php
require_once __DIR__ . '/includes/funcoes.php';
exigirEleitor();

$eleicaoId = (int) ($_GET['eleicao_id'] ?? 0);
$usuarioId = (int) $_SESSION['usuario_id'];

$consultaEleicao = $conexao->prepare(
    'SELECT id, titulo, cargo, situacao FROM eleicoes WHERE id = ?'
);
$consultaEleicao->bind_param('i', $eleicaoId);
$consultaEleicao->execute();
$eleicao = $consultaEleicao->get_result()->fetch_assoc();

$tela = 'votacao';
$aviso = '';
$listaCandidatos = [];

if (!$eleicao || $eleicao['situacao'] !== 'ABERTA') {
    $eleicao = null;
    $tela = 'aviso';
    $aviso = 'Esta eleição não está disponível para votação.';
} else {
    $consultaComparecimento = $conexao->prepare(
        'SELECT id FROM comparecimentos WHERE eleicao_id = ? AND usuario_id = ?'
    );
    $consultaComparecimento->bind_param('ii', $eleicaoId, $usuarioId);
    $consultaComparecimento->execute();
    $eleitorJaVotou = $consultaComparecimento->get_result()->fetch_assoc();

    if (isset($_GET['registrado']) && $eleitorJaVotou) {
        $tela = 'fim';
    } elseif ($eleitorJaVotou) {
        $tela = 'aviso';
        $aviso = 'Você já votou nesta eleição.';
    }

    $consultaCandidatos = $conexao->prepare(
        'SELECT numero, nome, chapa, foto
         FROM candidatos
         WHERE eleicao_id = ?
         ORDER BY numero'
    );
    $consultaCandidatos->bind_param('i', $eleicaoId);
    $consultaCandidatos->execute();
    $listaCandidatos = $consultaCandidatos->get_result()->fetch_all(MYSQLI_ASSOC);

    // A urna recebe uma imagem padrão quando o candidato não possui foto.
    foreach ($listaCandidatos as &$candidato) {
        if (empty($candidato['foto'])) {
            $candidato['foto'] = 'assets/silhueta.svg';
        }
    }
    unset($candidato);
}

$dadosEleicao = $eleicao;
$dadosCandidatos = $listaCandidatos;

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Urna eletrônica</title>
    <link rel="stylesheet" href="assets/urna.css">
</head>
<body>
    <header class="topo">
        <span>Eleitor: <strong><?= escapar($_SESSION['nome']) ?></strong></span>
        <a href="logout.php">Sair</a>
    </header>

    <main class="urna">
        <div class="visor">
            <section id="tela-votacao" class="tela">
                <div class="visor-topo" id="v-eleicao"></div>

                <div class="visor-corpo">
                    <div class="visor-dados">
                        <p class="seu-voto" id="v-seu-voto">SEU VOTO PARA</p>
                        <h1 class="cargo" id="v-cargo"></h1>

                        <div class="linha-numero" id="v-linha-numero">
                            <span>Número:</span>
                            <span class="digitos" id="v-digitos"></span>
                        </div>

                        <div class="dados-candidato" id="v-candidato" hidden>
                            <p>Nome: <strong id="v-nome"></strong></p>
                            <p>Chapa: <strong id="v-chapa"></strong></p>
                        </div>

                        <div class="dados-candidato" id="v-nulo" hidden>VOTO NULO</div>
                        <div class="centro-branco" id="v-branco" hidden>VOTO EM BRANCO</div>
                    </div>

                    <figure class="visor-foto" id="v-foto-box" hidden>
                        <img id="v-foto" alt="Foto do candidato">
                        <figcaption>Candidato</figcaption>
                    </figure>
                </div>

                <div class="visor-rodape" id="v-rodape" hidden>
                    Aperte CONFIRMA para confirmar ou CORRIGE para reiniciar.
                </div>
            </section>

            <section id="tela-fim" class="tela centro" hidden>
                <span class="fim">FIM</span>
            </section>

            <section id="tela-aviso" class="tela centro" hidden>
                <p class="aviso-texto" id="v-aviso"></p>
            </section>
        </div>

        <div class="painel">
            <div class="painel-titulo">URNA ELETRÔNICA</div>

            <div class="teclas">
                <?php for ($numeroTecla = 1; $numeroTecla <= 9; $numeroTecla++): ?>
                    <button class="tecla" type="button" data-tecla="<?= $numeroTecla ?>">
                        <?= $numeroTecla ?>
                    </button>
                <?php endfor; ?>
                <button class="tecla tecla-zero" type="button" data-tecla="0">0</button>
            </div>

            <div class="acoes">
                <button class="acao branco" id="btn-branco" type="button">BRANCO</button>
                <button class="acao corrige" id="btn-corrige" type="button">CORRIGE</button>
                <button class="acao confirma" id="btn-confirma" type="button">CONFIRMA</button>
            </div>
        </div>
    </main>

    <form id="form-voto" action="registrar_voto.php" method="post">
        <input type="hidden" name="eleicao_id" id="f-eleicao">
        <input type="hidden" name="voto" id="f-voto">
    </form>

    <script>
        const eleicao = <?= json_encode($dadosEleicao, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const candidatos = <?= json_encode($dadosCandidatos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const tela = <?= json_encode($tela) ?>;
        const aviso = <?= json_encode($aviso, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const MODO_DEMO = false;
    </script>
    <script src="assets/urna.js"></script>
</body>
</html>
