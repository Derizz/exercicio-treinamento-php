<?php
declare(strict_types=1);

$recados = [
['id' => 1, 'autor' => 'Ana', 'texto'
=> 'Reunião às 14h na sala 3.', 'site' =>
'https://exemplo.com/ana', 'cor' => '#cc0000'],
['id' => 2, 'autor' => '<script>alert(1)</script>', 'texto'
=> 'Olá & bem-vindos!', 'site' =>
'https://exemplo.com', 'cor' => 'blue'],
['id' => 3, 'autor' => 'Bruno "O Grande"', 'texto'
=> "Linha 1\nLinha 2 com <b>negrito</b>", 'site' =>
'javascript:alert(1)', 'cor' => 'red;
background:url(//evil.example)'],
['id' => 4, 'autor' => "Carla d'Ávila", 'texto'
=> '<img src=x onerror=alert(1)>', 'site' => '//
evil.example/phish', 'cor' => 'green'],
['id' => 5, 'autor' => 'Diego', 'texto'
=> '" onmouseover="alert(1)', 'site' => '/
docs/regras.php?x=1&y=2', 'cor' => '#000'],
['id' => 6, 'autor' => 'Elisa', 'texto'
=> 'Texto com acento: pressé, ação, ñ.', 'site' =>
'data:text/html,<script>alert(1)</script>', 'cor' => '#0a0'],
['id' => 7, 'autor' => 'Fábio', 'texto'
=> '</title><script>alert(1)</script>', 'site' =>
'HTTPS://Exemplo.com/Fabio', 'cor' => 'purple'],
];


// funcoes

function e (string|int|float|null $valor): string
{
return htmlspecialchars((string) ($valor ??
''), ENT_QUOTES | ENT_SUBSTITUTE,
'UTF-8');

}

function textoComQuebras(string $texto): string
{
return nl2br(e($texto));
}


function lerBusca(array $origem): string 
{

    if (!isset($origem['q']) || !is_string($origem['q'])) {
        return '';
        
    }
    
    $texto = trim($origem['q']);

    if (mb_strlen($texto, 'UTF-8') > 60) {
        $texto = mb_substr($texto, 0, 60, 'UTF-8');
    }
    return $texto;
}

function tituloDaPagina(array $recados): string
{
    $total = count($recados);

    if ($total === 0) {
    return 'Mural (0 recados)';
    }
    $ultimo = $recados[$total -1];
    $autor = is_array($ultimo) && isset($ultimo['autor']) && is_string($ultimo['autor'])
        ? $ultimo['autor']
        : '';
    return "Mural ({$total} recados) - último: {$autor}";
}

function renderizarRecado(array $recado): string
{
    $autorRaw = isset($recado['autor']) && is_string($recado['autor']) ? $recado['autor'] : '';
    $autor = e($autorRaw);

    $mensagemRaw = '';
    if (isset($recado['mensagem']) && is_string($recado['mensagem'])) {
        $mensagemRaw = $recado['mensagem'];
    } elseif (isset($recado['texto']) && is_string($recado['texto'])) {
        $mensagemRaw = $recado['texto'];
    }
    $textoHtml = textoComQuebras($mensagemRaw);

    $corRaw = isset($recado['cor']) && is_string($recado['cor']) ? $recado['cor'] : '';
    $corValida = corSegura($corRaw) ?? '#cccccc';
    $corEscapada = e($corValida);

    $siteRaw = '';
    if (isset($recado['site']) && is_string($recado['site'])) {
        $siteRaw = $recado['site'];
    } elseif (isset($recado['url']) && is_string($recado['url'])) {
        $siteRaw = $recado['url'];
    }
    $urlValida = enderecoSeguro($siteRaw);

    if ($urlValida === null) {
        $blocoSite = '<p>Site não informado ou inválido.</p>';
    } else {
        $urlEscapada = e($urlValida);
        $rel = preg_match('/^https?:\/\//i', $urlValida)
            ? ' rel="noopener noreferrer nofollow"'
            : '';
        $blocoSite = "<p><a href=\"{$urlEscapada}\"{$rel}>Site de {$autor}</a></p>";
    }

    $idRaw = isset($recado['id']) && (is_string($recado['id']) || is_int($recado['id']))
        ? $recado['id']
        : '';
    $queryEscapada = e(http_build_query(['responder' => $idRaw]));

    return <<<HTML
<article class="recado" title="Recado de {$autor}" data-autor="{$autor}" style="border-color: {$corEscapada}">
  <h2>{$autor}</h2>
  <p>{$textoHtml}</p>
  {$blocoSite}
  <p><a href="mural.php?{$queryEscapada}">Responder</a></p>
</article>
HTML;
}

function filtrarRecados(array $recados, string $termo): array
{
    if ($termo === '') {
        return $recados;
    }

    $filtrados = [];

    foreach ($recados as $recado) {
        if (!is_array($recado)) {
            continue;
        }

        $autor = isset($recado['autor']) && is_string($recado['autor']) ? $recado['autor'] : '';
        $texto = '';
        if (isset($recado['mensagem']) && is_string($recado['mensagem'])) {
            $texto = $recado['mensagem'];
        } elseif (isset($recado['texto']) && is_string($recado['texto'])) {
            $texto = $recado['texto'];
        }

        $bateAutor = mb_stripos($autor, $termo, 0, 'UTF-8') !== false;
        $bateTexto = mb_stripos($texto, $termo, 0, 'UTF-8') !== false;

        if ($bateAutor || $bateTexto) {
            $filtrados[] = $recado;
        }
    }

    return $filtrados;
}

function renderizarMural(array $recados): string
{
    if ($recados === []) {
        return '<p class="vazio">Nenhum recado encontrado.</p>';
    }

    $partes = [];
    foreach ($recados as $recado) {
        if (is_array($recado)) {
            $partes[] = renderizarRecado($recado);
        }
    }

    return implode("\n", $partes);
}

function enderecoSeguro(string $url): ?string
{
    $limpa = trim($url);

    if ($limpa === '' || preg_match('/[\x00-\x1F\x7F\s]/', $limpa) === 1) {
        return null;
    }

    if (preg_match('/^https?:\/\/[^\/\s\\\\]+/i', $limpa) === 1) {
        return $limpa;
    }

    if (preg_match('/^\/(?![\/\\\\])/', $limpa) === 1) {
        return $limpa;
    }

    return null;
}

function corSegura(string $cor, string $padrao = '#444444'): string
{
    $limpa = strtolower(trim($cor));
    $nomesPermitidos = ['red', 'green', 'blue', 'purple', 'black', 'orange', 'gray'];

    if (preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/', $limpa) === 1) {
        return $limpa;
    }

    if (in_array($limpa, $nomesPermitidos, true)) {
        return $limpa;
    }

    return $padrao;
}

function verificarHtml(string $html): array
{
    $problemas = [];

    if (preg_match('/<script\b/i', $html) === 1) {
        $problemas[] = 'script';
    }

    if (preg_match('/<img\b/i', $html) === 1) {
        $problemas[] = 'img';
    }

    if (preg_match('/<\/?b\b/i', $html) === 1) {
        $problemas[] = 'negrito';
    }

    if (preg_match('/href\s*=\s*"\s*(?:javascript:|data:|\/\/)/i', $html) === 1) {
        $problemas[] = 'href';
    }

    if (preg_match('/"\s+on[a-z]+\s*=/i', $html) === 1) {
        $problemas[] = 'evento';
    }

    if (preg_match_all('/<\/title\s*>/i', $html) > 1) {
        $problemas[] = 'title';
    }

    return array_values(array_unique($problemas));
}

$termoBusca = lerBusca($_GET);
$recadosExibidos = filtrarRecados($recados, $termoBusca);
$htmlMural = renderizarMural($recadosExibidos);
$problemasMural = verificarHtml($htmlMural);

// Versão propositalmente insegura apenas para testar o verificador
$muralInseguroPartes = [];
foreach ($recados as $r) {
    $muralInseguroPartes[] = '<article style="border-color: ' . ($r['cor'] ?? '') . '">'
        . '<h2>' . ($r['autor'] ?? '') . '</h2>'
        . '<p>' . nl2br((string) ($r['texto'] ?? '')) . '</p>'
        . '<a href="' . ($r['site'] ?? '') . '">Site</a>'
        . '</article>';
}
$problemasInseguro = verificarHtml(implode("\n", $muralInseguroPartes));

$resultadosTestes = [
    ['e("<b>")', e('<b>') === '&lt;b&gt;'],
    ['e("d\'Ávila")', e("d'Ávila") === 'd&#039;&Aacute;vila' || e("d'Ávila") === 'd&#039;Ávila'],
    ['enderecoSeguro("javascript:alert(1)")', enderecoSeguro('javascript:alert(1)') === null],
    ['enderecoSeguro("//evil.example/phish")', enderecoSeguro('//evil.example/phish') === null],
    ['enderecoSeguro("/docs/regras.php?x=1&y=2")', enderecoSeguro('/docs/regras.php?x=1&y=2') === '/docs/regras.php?x=1&y=2'],
    ['corSegura("blue")', corSegura('blue') === 'blue'],
    ['corSegura("red; background:url(//evil.example)")', corSegura('red; background:url(//evil.example)') === '#444444'],
    ['verificarHtml(mural real) vazio', $problemasMural === []],
    ['verificarHtml(mural inseguro) detecta falhas', count($problemasInseguro) > 0],
];

$totalOk = 0;
foreach ($resultadosTestes as $teste) {
    if ($teste[1] === true) {
        $totalOk++;
    }
}
$totalTestes = count($resultadosTestes);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title><?= e(tituloDaPagina($recados)) ?></title>
</head>
<body>
  <h1>Mural de Recados</h1>

  <form method="get">
    <label for="busca-q">Buscar por autor ou texto:</label>
    <input id="busca-q" type="search" name="q" value="<?= e($termoBusca) ?>">
    <button type="submit">Filtrar</button>
  </form>

  <?php if ($termoBusca !== ''): ?>
    <p>Resultados para: <?= e($termoBusca) ?> (<?= count($recadosExibidos) ?> recados)</p>
  <?php endif; ?>

  <section aria-label="Mural">
    <?= $htmlMural ?>
  </section>

  <section aria-label="Verificador automático">
    <h2>Verificador de HTML</h2>
    <?php if ($problemasMural === []): ?>
      <p>Nenhum problema encontrado</p>
    <?php else: ?>
      <ul>
        <?php foreach ($problemasMural as $codigo): ?>
          <li><?= e($codigo) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section aria-label="Testes">
    <h2>Testes</h2>
    <p><?= $totalOk ?> de <?= $totalTestes ?> passaram</p>
    <table>
      <thead>
        <tr>
          <th>Caso</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($resultadosTestes as $teste): ?>
          <tr>
            <td><?= e($teste[0]) ?></td>
            <td><?= $teste[1] ? 'OK' : 'FALHOU' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</body>
</html>