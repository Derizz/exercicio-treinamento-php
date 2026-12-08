<?php
declare(strict_types=1);

$idiomaRodape = isset($idioma) && is_string($idioma) ? $idioma : 'pt';
$textosRodape = isset($textos) && is_array($textos) ? $textos : [];
$textoRodape = sprintf(t('rodape', $idiomaRodape, $textosRodape), date('Y'));
?>
  </main>

  <footer><?= e($textoRodape) ?></footer>
</body>
</html>