<?php
declare(strict_types=1);

$nomeSite = isset($config['nome_do_site']) && is_string($config['nome_do_site'])
    ? $config['nome_do_site']
    : 'Loja Lyon';
$idiomaPadrao = isset($config['idioma_padrao']) && is_string($config['idioma_padrao'])
    ? $config['idioma_padrao']
    : 'pt';
$idiomasPermitidos = isset($config['idiomas']) && is_array($config['idiomas'])
    ? $config['idiomas']
    : ['pt', 'fr'];
$menuItens = isset($config['menu']) && is_array($config['menu'])
    ? $config['menu']
    : [];

$tituloCompleto = ($titulo ?? '') . ' - ' . $nomeSite;
$rotuloNav = $idioma === 'fr' ? 'Navigation principale' : 'Navegação principal';
$rotuloPular = $idioma === 'fr' ? 'Aller au contenu principal' : 'Pular para o conteúdo';
?>
<!DOCTYPE html>
<html lang="<?= e($idioma) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($tituloCompleto) ?></title>
</head>
<body>
  <a href="#conteudo"><?= e($rotuloPular) ?></a>

  <header>
    <p><?= e($nomeSite) ?></p>

    <nav aria-label="<?= e($rotuloNav) ?>">
      <ul>
        <?php foreach ($menuItens as $item): ?>
          <?php
          if (!is_array($item)) {
              continue;
          }
          $idItem = isset($item['id']) && is_string($item['id']) ? $item['id'] : '';
          $hrefItem = isset($item['href']) && is_string($item['href']) ? $item['href'] : 'index.php';
          $chaveRotulo = isset($item['rotulo']) && is_string($item['rotulo']) ? $item['rotulo'] : '';
          $rotuloTraduzido = t($chaveRotulo, $idioma, $textos);
          $linkMenu = url($hrefItem, $idioma, $idiomaPadrao);
          $atual = $idItem === $paginaAtual;
          ?>
          <li>
            <?php if ($atual): ?>
              <a href="<?= e($linkMenu) ?>" aria-current="page"><?= e($rotuloTraduzido) ?></a>
            <?php else: ?>
              <a href="<?= e($linkMenu) ?>"><?= e($rotuloTraduzido) ?></a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div aria-label="<?= e($idioma === 'fr' ? 'Langue' : 'Idioma') ?>">
      <?php foreach ($idiomasPermitidos as $langOpcao): ?>
        <?php if (is_string($langOpcao)): ?>
          <a href="<?= e(url($paginaAtual === 'inicio' ? 'index.php' : $paginaAtual . '.php', $langOpcao, $idiomaPadrao)) ?>" lang="<?= e($langOpcao) ?>" hreflang="<?= e($langOpcao) ?>">
            <?= e(strtoupper($langOpcao)) ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </header>

  <main id="conteudo">