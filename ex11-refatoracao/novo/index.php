<?php
declare(strict_types=1);

require_once __DIR__ . '/src/funcoes.php';
$config = require_once __DIR__ . '/src/config.php';
$textos = require_once __DIR__ . '/src/textos.php';

$idiomaPadrao = $config['idioma_padrao'];
$idioma = escolherIdioma($_GET, $config['idiomas'], $idiomaPadrao);
$paginaAtual = 'inicio';
$titulo = t('titulo_inicio', $idioma, $textos);

$nomeVisitante = 'visitante';
if (isset($_GET['nome']) && is_string($_GET['nome'])) {
    $nomeLimpo = trim($_GET['nome']);
    if ($nomeLimpo !== '' && mb_strlen($nomeLimpo, 'UTF-8') <= 40) {
        $nomeVisitante = $nomeLimpo;
    }
}

$saudacaoTexto = sprintf(t('saudacao', $idioma, $textos), $nomeVisitante);
$boasVindasTexto = t('boas_vindas', $idioma, $textos);

require_once __DIR__ . '/layout/cabecalho.php';
?>
<h1><?= e($saudacaoTexto) ?></h1>
<p><?= e($boasVindasTexto) ?></p>
<?php
require_once __DIR__ . '/layout/rodape.php';