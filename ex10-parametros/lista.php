<?php
declare(strict_types=1);

$produtos = [];
for ($i = 1; $i <= 23; $i++) {
    $produtos[] = [
        'nome' => sprintf('Produto %02d', $i),
        'preco' => 10 + $i * 2.5,
        'estoque' => ($i * 7) % 30,
    ];
}

function e(string|int|float|null $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lerOpcao(array $origem, string $chave, array $permitidas, string $padrao): string
{
    if (!array_key_exists($chave, $origem) || !is_string($origem[$chave])) {
        return $padrao;
    }

    $valor = $origem[$chave];
    return in_array($valor, $permitidas, true) ? $valor : $padrao;
}

function lerInteiro(array $origem, string $chave, int $padrao, int $min, int $max): int
{
    if (!array_key_exists($chave, $origem) || !is_string($origem[$chave])) {
        return $padrao;
    }

    $texto = trim($origem[$chave]);
    if (preg_match('/^[0-9]+$/', $texto) !== 1) {
        return $padrao;
    }

    $semZeros = ltrim($texto, '0');
    if ($semZeros === '') {
        $semZeros = '0';
    }

    if (strlen($semZeros) > 9) {
        $numero = $max;
    } else {
        $numero = (int) $semZeros;
    }

    if ($numero < $min) {
        return $min;
    }
    if ($numero > $max) {
        return $max;
    }

    return $numero;
}

function lerBuscaParam(array $origem, string $chave, int $max): array
{
    if (!array_key_exists($chave, $origem) || !is_string($origem[$chave])) {
        return ['valor' => '', 'ignorada' => false];
    }

    $texto = trim($origem[$chave]);
    if (mb_strlen($texto, 'UTF-8') > $max) {
        return ['valor' => '', 'ignorada' => true];
    }

    return ['valor' => $texto, 'ignorada' => false];
}

function lerParametrosDaLista(array $origem): array
{
    $lang = lerOpcao($origem, 'lang', ['en', 'fr'], 'en');
    $ordem = lerOpcao($origem, 'ordem', ['nome', 'preco', 'estoque'], 'nome');
    $dir = lerOpcao($origem, 'dir', ['asc', 'desc'], 'asc');
    $pagina = lerInteiro($origem, 'pagina', 1, 1, 1000);

    $porPaginaRaw = lerOpcao($origem, 'porPagina', ['5', '10', '20'], '10');
    $porPagina = (int) $porPaginaRaw;

    $busca = lerBuscaParam($origem, 'q', 50);

    return [
        'lang' => $lang,
        'ordem' => $ordem,
        'dir' => $dir,
        'pagina' => $pagina,
        'porPagina' => $porPagina,
        'q' => $busca['valor'],
        'qIgnorada' => $busca['ignorada'],
    ];
}

function montarUrl(string $pagina, array $params, array $alterar = []): string
{
    $padroes = [
        'lang' => 'en',
        'ordem' => 'nome',
        'dir' => 'asc',
        'pagina' => 1,
        'porPagina' => 10,
        'q' => '',
    ];

    $estado = [
        'lang' => isset($params['lang']) && is_string($params['lang']) ? $params['lang'] : 'en',
        'ordem' => isset($params['ordem']) && is_string($params['ordem']) ? $params['ordem'] : 'nome',
        'dir' => isset($params['dir']) && is_string($params['dir']) ? $params['dir'] : 'asc',
        'pagina' => isset($params['pagina']) && is_int($params['pagina']) ? $params['pagina'] : 1,
        'porPagina' => isset($params['porPagina']) && is_int($params['porPagina']) ? $params['porPagina'] : 10,
        'q' => isset($params['q']) && is_string($params['q']) ? $params['q'] : '',
    ];

    $chavesConhecidas = ['lang', 'ordem', 'dir', 'pagina', 'porPagina', 'q'];
    $reiniciaPagina = false;

    foreach ($alterar as $chave => $valor) {
        if (!is_string($chave) || !in_array($chave, $chavesConhecidas, true)) {
            continue;
        }

        if ($chave === 'pagina' && is_int($valor)) {
            $estado['pagina'] = $valor;
        } elseif ($chave === 'porPagina' && is_int($valor)) {
            if ($estado['porPagina'] !== $valor) {
                $estado['porPagina'] = $valor;
                $reiniciaPagina = true;
            }
        } elseif (is_string($valor)) {
            if ($estado[$chave] !== $valor) {
                $estado[$chave] = $valor;
                if (in_array($chave, ['ordem', 'dir', 'q'], true)) {
                    $reiniciaPagina = true;
                }
            }
        }
    }

    if ($reiniciaPagina) {
        $estado['pagina'] = 1;
    }

    $queryParams = [];
    foreach ($chavesConhecidas as $chave) {
        $valorAtual = $estado[$chave];
        $valorPadrao = $padroes[$chave];

        if ($chave === 'q') {
            if ($valorAtual !== '') {
                $queryParams['q'] = $valorAtual;
            }
            continue;
        }

        if ($valorAtual !== $valorPadrao) {
            $queryParams[$chave] = $valorAtual;
        }
    }

    if ($queryParams === []) {
        return $pagina;
    }

    return $pagina . '?' . http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);
}

function filtrarOrdenar(array $produtos, array $params): array
{
    $q = isset($params['q']) && is_string($params['q']) ? $params['q'] : '';
    $ordem = isset($params['ordem']) && is_string($params['ordem']) ? $params['ordem'] : 'nome';
    $dir = isset($params['dir']) && is_string($params['dir']) ? $params['dir'] : 'asc';

    $lista = [];
    foreach ($produtos as $idx => $item) {
        if (!is_array($item)) {
            continue;
        }
        $nome = isset($item['nome']) && is_string($item['nome']) ? $item['nome'] : '';
        if ($q !== '' && mb_stripos($nome, $q, 0, 'UTF-8') === false) {
            continue;
        }
        $lista[] = [
            'idx' => $idx,
            'item' => $item,
        ];
    }

    usort($lista, static function (array $a, array $b) use ($ordem, $dir): int {
        $itemA = $a['item'];
        $itemB = $b['item'];

        if ($ordem === 'preco') {
            $cmp = ((float) ($itemA['preco'] ?? 0)) <=> ((float) ($itemB['preco'] ?? 0));
        } elseif ($ordem === 'estoque') {
            $cmp = ((int) ($itemA['estoque'] ?? 0)) <=> ((int) ($itemB['estoque'] ?? 0));
        } else {
            $cmp = strcmp((string) ($itemA['nome'] ?? ''), (string) ($itemB['nome'] ?? ''));
        }

        if ($cmp === 0) {
            return $a['idx'] <=> $b['idx'];
        }

        return $dir === 'desc' ? -$cmp : $cmp;
    });

    return array_map(static fn(array $entry): array => $entry['item'], $lista);
}

function paginar(array $lista, int $pagina, int $porPagina): array
{
    $total = count($lista);
    if ($total === 0) {
        return [
            'itens' => [],
            'pagina' => 1,
            'totalPaginas' => 0,
        ];
    }

    $porPaginaSeguro = max(1, $porPagina);
    $totalPaginas = (int) ceil($total / $porPaginaSeguro);

    $paginaAjustada = $pagina;
    if ($paginaAjustada < 1) {
        $paginaAjustada = 1;
    } elseif ($paginaAjustada > $totalPaginas) {
        $paginaAjustada = $totalPaginas;
    }

    $offset = ($paginaAjustada - 1) * $porPaginaSeguro;
    $itens = array_slice($lista, $offset, $porPaginaSeguro);

    return [
        'itens' => $itens,
        'pagina' => $paginaAjustada,
        'totalPaginas' => $totalPaginas,
    ];
}

function linksDePaginacao(array $params, int $totalPaginas): array
{
    if ($totalPaginas <= 0) {
        return [];
    }

    $paginaAtual = isset($params['pagina']) && is_int($params['pagina']) ? $params['pagina'] : 1;
    $links = [];

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $links[] = [
            'numero' => $p,
            'url' => montarUrl('lista.php', $params, ['pagina' => $p]),
            'atual' => $p === $paginaAtual,
        ];
    }

    return $links;
}

function linksDeOrdenacao(array $params): array
{
    $ordemAtual = isset($params['ordem']) && is_string($params['ordem']) ? $params['ordem'] : 'nome';
    $dirAtual = isset($params['dir']) && is_string($params['dir']) ? $params['dir'] : 'asc';
    $opcoes = ['nome', 'preco', 'estoque'];
    $resultado = [];

    foreach ($opcoes as $opcao) {
        $ativa = $opcao === $ordemAtual;
        if ($ativa) {
            $novaDir = $dirAtual === 'asc' ? 'desc' : 'asc';
        } else {
            $novaDir = 'asc';
        }

        $resultado[] = [
            'ordem' => $opcao,
            'url' => montarUrl('lista.php', $params, [
                'ordem' => $opcao,
                'dir' => $novaDir,
                'pagina' => 1,
            ]),
            'ativa' => $ativa,
        ];
    }

    return $resultado;
}

$params = lerParametrosDaLista($_GET);
$filtrados = filtrarOrdenar($produtos, $params);
$paginado = paginar($filtrados, $params['pagina'], $params['porPagina']);
$paramsEfetivos = $params;
$paramsEfetivos['pagina'] = $paginado['pagina'];

$linksOrdem = linksDeOrdenacao($paramsEfetivos);
$linksPaginas = linksDePaginacao($paramsEfetivos, $paginado['totalPaginas']);

$textos = [
    'en' => [
        'titulo' => 'Product Catalog',
        'h1' => 'Product Catalog',
        'buscarLabel' => 'Search by name:',
        'buscarBtn' => 'Filter',
        'colNome' => 'Name',
        'colPreco' => 'Price',
        'colEstoque' => 'Stock',
        'vazio' => 'No products found.',
        'qIgnorada' => 'Search query was ignored because it exceeded 50 characters.',
        'paginacaoAria' => 'Pagination',
        'paginaLabel' => 'Page',
        'resumo' => 'Page %d of %d - %d products',
        'tamanhoPagina' => 'Per page:',
        'idiomaLabel' => 'Language:',
    ],
    'fr' => [
        'titulo' => 'Catalogue de produits',
        'h1' => 'Catalogue de produits',
        'buscarLabel' => 'Rechercher par nom :',
        'buscarBtn' => 'Filtrer',
        'colNome' => 'Nom',
        'colPreco' => 'Prix',
        'colEstoque' => 'Stock',
        'vazio' => 'Aucun produit trouvé.',
        'qIgnorada' => 'La recherche a été ignorée car elle dépassait 50 caractères.',
        'paginacaoAria' => 'Pagination',
        'paginaLabel' => 'Page',
        'resumo' => 'Page %d sur %d - %d produits',
        'tamanhoPagina' => 'Par page :',
        'idiomaLabel' => 'Langue :',
    ],
];

$t = $textos[$params['lang']] ?? $textos['en'];
$totalFiltrados = count($filtrados);

$testesEx10 = [
    ['lerOpcao fr', lerOpcao(['lang' => 'fr'], 'lang', ['en', 'fr'], 'en') === 'fr'],
    ['lerOpcao FR -> en', lerOpcao(['lang' => 'FR'], 'lang', ['en', 'fr'], 'en') === 'en'],
    ['lerInteiro 007 -> 7', lerInteiro(['pagina' => '007'], 'pagina', 5, 1, 50) === 7],
    ['lerInteiro gigante -> max', lerInteiro(['pagina' => '99999999999999999999'], 'pagina', 5, 1, 50) === 50],
    ['lerBuscaParam 50 ç ok', lerBuscaParam(['q' => str_repeat('ç', 50)], 'q', 50) === ['valor' => str_repeat('ç', 50), 'ignorada' => false]],
    ['lerBuscaParam 51 ç ignorada', lerBuscaParam(['q' => str_repeat('ç', 51)], 'q', 50) === ['valor' => '', 'ignorada' => true]],
    ['montarUrl maçã & pera', montarUrl('lista.php', ['lang' => 'en', 'ordem' => 'nome', 'dir' => 'asc', 'pagina' => 1, 'porPagina' => 10, 'q' => 'maçã & pera']) === 'lista.php?q=ma%C3%A7%C3%A3%20%26%20pera'],
    ['paginar 23 itens (10/pag) -> 3 paginas', paginar($produtos, 1, 10)['totalPaginas'] === 3],
];

$okCount = 0;
foreach ($testesEx10 as $itemTeste) {
    if ($itemTeste[1] === true) {
        $okCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($params['lang']) ?>">
<head>
  <meta charset="UTF-8">
  <title><?= e($t['titulo']) ?></title>
</head>
<body>
  <h1><?= e($t['h1']) ?></h1>

  <div>
    <span><?= e($t['idiomaLabel']) ?></span>
    <a href="<?= e(montarUrl('lista.php', $paramsEfetivos, ['lang' => 'en'])) ?>" lang="en" hreflang="en">EN</a>
    <a href="<?= e(montarUrl('lista.php', $paramsEfetivos, ['lang' => 'fr'])) ?>" lang="fr" hreflang="fr">FR</a>
  </div>

  <div>
    <span><?= e($t['tamanhoPagina']) ?></span>
    <?php foreach ([5, 10, 20] as $tam): ?>
      <a href="<?= e(montarUrl('lista.php', $paramsEfetivos, ['porPagina' => $tam])) ?>"><?= e((string) $tam) ?></a>
    <?php endforeach; ?>
  </div>

  <form method="get">
    <label for="campo-q"><?= e($t['buscarLabel']) ?></label>
    <input id="campo-q" type="search" name="q" value="<?= e($params['q']) ?>">
    <input type="hidden" name="lang" value="<?= e($params['lang']) ?>">
    <input type="hidden" name="ordem" value="<?= e($params['ordem']) ?>">
    <input type="hidden" name="dir" value="<?= e($params['dir']) ?>">
    <input type="hidden" name="porPagina" value="<?= e((string) $params['porPagina']) ?>">
    <button type="submit"><?= e($t['buscarBtn']) ?></button>
  </form>

  <?php if ($params['qIgnorada'] === true): ?>
    <p><?= e($t['qIgnorada']) ?></p>
  <?php endif; ?>

  <?php if ($totalFiltrados === 0): ?>
    <p><?= e($t['vazio']) ?></p>
  <?php else: ?>
    <p><?= e(sprintf($t['resumo'], $paginado['pagina'], $paginado['totalPaginas'], $totalFiltrados)) ?></p>

    <table>
      <thead>
        <tr>
          <?php
          $mapaColunas = [
              'nome' => $t['colNome'],
              'preco' => $t['colPreco'],
              'estoque' => $t['colEstoque'],
          ];
          foreach ($linksOrdem as $linkOrd):
              $colKey = $linkOrd['ordem'];
              $rotuloCol = $mapaColunas[$colKey] ?? $colKey;
              $ariaSort = 'none';
              if ($linkOrd['ativa'] === true) {
                  $ariaSort = $params['dir'] === 'desc' ? 'descending' : 'ascending';
              }
          ?>
            <th aria-sort="<?= e($ariaSort) ?>">
              <a href="<?= e($linkOrd['url']) ?>"><?= e($rotuloCol) ?></a>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($paginado['itens'] as $prod): ?>
          <tr>
            <td><?= e((string) ($prod['nome'] ?? '')) ?></td>
            <td>R$ <?= e(number_format((float) ($prod['preco'] ?? 0), 2, ',', '.')) ?></td>
            <td><?= e((string) ($prod['estoque'] ?? 0)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php if ($linksPaginas !== []): ?>
      <nav aria-label="<?= e($t['paginacaoAria']) ?>">
        <?php foreach ($linksPaginas as $linkPag): ?>
          <?php if ($linkPag['atual'] === true): ?>
            <a href="<?= e($linkPag['url']) ?>" aria-current="page"><?= e((string) $linkPag['numero']) ?></a>
          <?php else: ?>
            <a href="<?= e($linkPag['url']) ?>"><?= e((string) $linkPag['numero']) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>

  <section aria-label="Testes">
    <h2>Testes</h2>
    <p><?= e((string) $okCount) ?> de <?= e((string) count($testesEx10)) ?> passaram</p>
    <table>
      <thead>
        <tr>
          <th>Teste</th>
          <th>Resultado</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($testesEx10 as $teste): ?>
          <tr>
            <td><?= e($teste[0]) ?></td>
            <td><?= $teste[1] === true ? 'OK' : 'FALHOU' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</body>
</html>