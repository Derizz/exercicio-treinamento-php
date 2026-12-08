<?php
declare(strict_types=1);

require_once __DIR__ . '/src/funcoes.php';
$config = require_once __DIR__ . '/src/config.php';
$textos = require_once __DIR__ . '/src/textos.php';
$produtos = require_once __DIR__ . '/src/dados.php';

$idiomaPadrao = $config['idioma_padrao'];
$idioma = escolherIdioma($_GET, $config['idiomas'], $idiomaPadrao);
$paginaAtual = 'produtos';
$titulo = t('titulo_produtos', $idioma, $textos);

require_once __DIR__ . '/layout/cabecalho.php';
?>
<h1><?= e($titulo) ?></h1>
<ul>
  <?php foreach ($produtos as $produto): ?>
    <?php
    if (!is_array($produto)) {
        continue;
    }
    $nomeProduto = isset($produto['nome']) && is_string($produto['nome']) ? $produto['nome'] : '';
    $precoProduto = isset($produto['preco']) && (is_float($produto['preco']) || is_int($produto['preco']))
        ? (float) $produto['preco']
        : 0.0;
    ?>
    <li title="<?= e($nomeProduto) ?>"><?= e($nomeProduto) ?> <?= e(formatarPreco($precoProduto)) ?></li>
  <?php endforeach; ?>
</ul>
<?php
require_once __DIR__ . '/layout/rodape.php';