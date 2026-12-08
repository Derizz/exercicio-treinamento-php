<?php
declare(strict_types=1);

require_once __DIR__ . '/src/funcoes.php';
$config = require_once __DIR__ . '/src/config.php';
$textos = require_once __DIR__ . '/src/textos.php';

$idiomaPadrao = $config['idioma_padrao'];
$idioma = escolherIdioma($_GET, $config['idiomas'], $idiomaPadrao);
$paginaAtual = 'contato';
$titulo = t('titulo_contato', $idioma, $textos);

$resultadoPost = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultadoPost = lerTextoPost($_POST, 'msg', 200);
}

require_once __DIR__ . '/layout/cabecalho.php';
?>
<h1><?= e($titulo) ?></h1>

<form method="post">
  <label for="campo-msg"><?= e(t('label_msg', $idioma, $textos)) ?></label>
  <input id="campo-msg" type="text" name="msg" placeholder="<?= e(t('placeholder_msg', $idioma, $textos)) ?>">
  <button type="submit"><?= e(t('botao_enviar', $idioma, $textos)) ?></button>
</form>

<?php if ($resultadoPost !== null): ?>
  <?php if ($resultadoPost['longa'] === true): ?>
    <p><?= e(t('msg_longa', $idioma, $textos)) ?></p>
  <?php elseif ($resultadoPost['valor'] !== ''): ?>
    <p><?= e(sprintf(t('voce_disse', $idioma, $textos), $resultadoPost['valor'])) ?></p>
  <?php endif; ?>
<?php endif; ?>
<?php
require_once __DIR__ . '/layout/rodape.php';