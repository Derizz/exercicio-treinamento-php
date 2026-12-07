<?php

declare(strict_types=1);


// dadoss

$sistema = [
    '00123' => 10,
    '123'   => 4,
    '45'    => 7,
    '045'   => 0,
    '9001'  => 12,
    '7'     => 3,
    'A-100' => 5,
    'B-200' => null, // saldo não informado no sistema
];

$contagem = [
    '00123' => 10,
    '123'   => 6,
    '45'    => 7,
    '9001'  => 11,
    '8'     => 2,
    'A-100' => 5,
    'C-300' => 1,
    'B-200' => 0,
];


// funçoes principais


function normalizarSku(int|string $sku): string
{
    return (string) $sku;
}

function listarSkus(array $sistema, array $contagem): array
{
    $skus = [];

    foreach ($sistema as $chaveSistema => $_saldo) {
        $sku = normalizarSku($chaveSistema);
        if (!array_key_exists($sku, $skus)) {
            $skus[$sku] = true;
        }
    }

    foreach ($contagem as $chaveContagem => $_qtd) {
        $sku = normalizarSku($chaveContagem);
        if (!array_key_exists($sku, $skus)) {
            $skus[$sku] = true;
        }
    }

    return array_map(
        fn($k): string => normalizarSku($k),
        array_keys($skus)
    );
}

function classificarSku(string $sku, array $sistema, array $contagem): array
{
    $skuLimpo = normalizarSku($sku);

    $existeSistema = array_key_exists($skuLimpo, $sistema);
    $existeContagem = array_key_exists($skuLimpo, $contagem);

    $saldoSistema = null;
    if ($existeSistema && $sistema[$skuLimpo] !== null) {
        $saldoSistema = (int) $sistema[$skuLimpo];
    }

    $qtdContagem = null;
    if ($existeContagem && $contagem[$skuLimpo] !== null) {
        $qtdContagem = (int) $contagem[$skuLimpo];
    }

    if ($existeSistema && $saldoSistema === null) {
        return [
            'sku'       => $skuLimpo,
            'categoria' => 'saldo_ausente',
            'sistema'   => null,
            'contagem'  => $qtdContagem,
            'diferenca' => null,
        ];
    }

    if ($existeSistema && $existeContagem && $qtdContagem !== null) {
        if ($saldoSistema === $qtdContagem) {
            return [
                'sku'       => $skuLimpo,
                'categoria' => 'igual',
                'sistema'   => $saldoSistema,
                'contagem'  => $qtdContagem,
                'diferenca' => 0,
            ];
        }

        return [
            'sku'       => $skuLimpo,
            'categoria' => 'divergencia',
            'sistema'   => $saldoSistema,
            'contagem'  => $qtdContagem,
            'diferenca' => $qtdContagem - $saldoSistema,
        ];
    }

    if ($existeSistema && !$existeContagem) {
        return [
            'sku'       => $skuLimpo,
            'categoria' => 'somente_sistema',
            'sistema'   => $saldoSistema,
            'contagem'  => null,
            'diferenca' => null,
        ];
    }

    return [
        'sku'       => $skuLimpo,
        'categoria' => 'somente_contagem',
        'sistema'   => null,
        'contagem'  => $qtdContagem,
        'diferenca' => null,
    ];
}

function conciliar(array $sistema, array $contagem): array
{
    $skus = listarSkus($sistema, $contagem);

    $itens = array_map(
        fn(string $sku): array => classificarSku($sku, $sistema, $contagem),
        $skus
    );

    usort(
        $itens,
        fn(array $a, array $b): int => strcmp(
            normalizarSku($a['sku']),
            normalizarSku($b['sku'])
        )
    );

    return $itens;
}

function resumirConciliacao(array $itens): array
{
    $resumo = [
        'igual'            => 0,
        'divergencia'      => 0,
        'somente_sistema'  => 0,
        'somente_contagem' => 0,
        'saldo_ausente'    => 0,
        'unidadesAMais'    => 0,
        'unidadesAMenos'   => 0,
    ];

    foreach ($itens as $item) {
        $categoria = (string) ($item['categoria'] ?? '');
        if (array_key_exists($categoria, $resumo)) {
            $resumo[$categoria]++;
        }

        $diferenca = $item['diferenca'] ?? null;
        if (is_int($diferenca)) {
            if ($diferenca > 0) {
                $resumo['unidadesAMais'] += $diferenca;
            } elseif ($diferenca < 0) {
                $resumo['unidadesAMenos'] += abs($diferenca);
            }
        }
    }

    return $resumo;
}





function gerarAjustes(array $itens): array
{
    $divergencias = array_values(array_filter(
        $itens,
        fn(array $item): bool => ($item['categoria'] ?? '') === 'divergencia' && is_int($item['diferenca'] ?? null)
    ));

    $ajustes = array_map(
        fn(array $item): array => [
            'sku'    => normalizarSku($item['sku']),
            'ajuste' => (int) $item['diferenca'],
        ],
        $divergencias
    );

    usort(
        $ajustes,
        fn(array $a, array $b): int => (abs($b['ajuste']) <=> abs($a['ajuste']))
            ?: strcmp($a['sku'], $b['sku'])
    );

    return $ajustes;
}

function skusParecidos(array $skus): array
{
    $grupos = [];

    foreach ($skus as $skuBruto) {
        $sku = normalizarSku($skuBruto);
        if (preg_match('/^[0-9]+$/D', $sku) === 1) {
            $canonico = ltrim($sku, '0');
            if ($canonico === '') {
                $canonico = '0';
            }
            if (!array_key_exists($canonico, $grupos)) {
                $grupos[$canonico] = [];
            }
            if (!in_array($sku, $grupos[$canonico], true)) {
                $grupos[$canonico][] = $sku;
            }
        }
    }

    return array_values(array_filter(
        $grupos,
        fn(array $grupo): bool => count($grupo) > 1
    ));
}

// auxiliares de exibição

function e(string|int|float|bool|null $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatarDiferenca(?int $dif): string
{
    if ($dif === null) {
        return '—';
    }
    if ($dif > 0) {
        return '+' . $dif;
    }
    return (string) $dif;
}


// laboratorio de chaves e testes


$itensConciliados = conciliar($sistema, $contagem);
$resumo = resumirConciliacao($itensConciliados);
$ajustesSugeridos = gerarAjustes($itensConciliados);
$gruposParecidos = skusParecidos(listarSkus($sistema, $contagem));

// laboratório de chaves L1 a L6
$l1Tipos = [];
foreach ($sistema as $chave => $_v) {
    $l1Tipos[] = [
        'chave_lida' => $chave,
        'tipo'       => gettype($chave),
        'normalizada'=> normalizarSku($chave),
    ];
}

$l2MergeCount = count(array_merge($sistema, $contagem));
$l2PlusCount = count($sistema + $contagem);

$l3Soma = $sistema + $contagem;
$l3Recorte = [
    '123'   => $l3Soma['123'] ?? null,
    '9001'  => $l3Soma['9001'] ?? null,
    'B-200' => $l3Soma['B-200'] ?? null,
];

$chavesSistema = array_keys($sistema);
$l4Strict123 = in_array('123', $chavesSistema, true);
$l4Loose123 = in_array('123', $chavesSistema);
$l4Loose0123 = in_array('0123', $chavesSistema);
$l4Exists0123 = array_key_exists('0123', $sistema);

$l5ExistsB200 = array_key_exists('B-200', $sistema);
$l5IssetB200 = isset($sistema['B-200']);

$copiaKsort = $sistema;
ksort($copiaKsort);
$l6KsortPadrao = array_keys($copiaKsort);

$copiaKsortString = $sistema;
ksort($copiaKsortString, SORT_STRING);
$l6KsortString = array_keys($copiaKsortString);

ob_start();
echo "--- L1: array_keys(\$sistema) e gettype(\$sku) ---\n";
var_dump(array_keys($sistema));
var_dump($l1Tipos);

echo "\n--- L2: count(array_merge) vs count(operador +) ---\n";
var_dump($l2MergeCount, $l2PlusCount);

echo "\n--- L3: \$sistema + \$contagem em '123', '9001' e 'B-200' ---\n";
var_dump($l3Recorte);

echo "\n--- L4: in_array vs array_key_exists com '123' e '0123' ---\n";
var_dump($l4Strict123, $l4Loose123, $l4Loose0123, $l4Exists0123);

echo "\n--- L5: array_key_exists vs isset em 'B-200' (null) ---\n";
var_dump($l5ExistsB200, $l5IssetB200);

echo "\n--- L6: ksort() vs ksort(..., SORT_STRING) ---\n";
var_dump($l6KsortPadrao, $l6KsortString);

echo "\n--- L7: passagem de chave int sem normalizarSku em modo estrito ---\n";
echo "Se uma função exige (string \$sku) em declare(strict_types=1) e recebe uma chave int como 123 diretamente do foreach sem (string)/normalizarSku(), o PHP lança TypeError: Argument #1 (\$sku) must be of type string, int given.\n";
$saidaLab = (string) ob_get_clean();

// testes obrigatórios com outras listas
$tIguais = resumirConciliacao(conciliar(['10' => 5, 'A' => 0], ['10' => 5, 'A' => 0]));
$tContVazia = resumirConciliacao(conciliar(['1' => 3, '2' => 0, '3' => 8], []));
$tSistVazio = resumirConciliacao(conciliar([], ['x' => 2, '05' => 1]));
$tAmbosVaziosItens = conciliar([], []);
$tAmbosVaziosResumo = resumirConciliacao($tAmbosVaziosItens);
$tSaldoAusenteSoz = conciliar(['X-1' => null], []);
$tChaveZero = conciliar(['0' => 5], ['0' => 5]);
$tZeros = conciliar(['9' => 0], ['9' => 0]);
$tMaisContagem = resumirConciliacao(conciliar(['Z' => 1], ['Z' => 5]));

$ordemObtida = array_column($itensConciliados, 'sku');
$ordemEsperada = ['00123', '045', '123', '45', '7', '8', '9001', 'A-100', 'B-200', 'C-300'];

$testes = [
    [
        'nome'   => 'Conjunto principal: ordem strcmp e resumo exato',
        'passou' => $ordemObtida === $ordemEsperada
            && $resumo === [
                'igual'            => 3,
                'divergencia'      => 2,
                'somente_sistema'  => 2,
                'somente_contagem' => 2,
                'saldo_ausente'    => 1,
                'unidadesAMais'    => 2,
                'unidadesAMenos'   => 1,
            ],
    ],
    [
        'nome'   => 'Iguais: [\'10\' => 5, \'A\' => 0] nos dois',
        'passou' => $tIguais['igual'] === 2 && $tIguais['unidadesAMais'] === 0 && $tIguais['unidadesAMenos'] === 0,
    ],
    [
        'nome'   => 'Contagem vazia: 3 somente_sistema',
        'passou' => $tContVazia['somente_sistema'] === 3 && $tContVazia['igual'] === 0 && $tContVazia['divergencia'] === 0,
    ],
    [
        'nome'   => 'Sistema vazio: 2 somente_contagem',
        'passou' => $tSistVazio['somente_contagem'] === 2 && $tSistVazio['igual'] === 0,
    ],
    [
        'nome'   => 'Ambos vazios: lista vazia e resumo zerado sem erro',
        'passou' => $tAmbosVaziosItens === [] && $tAmbosVaziosResumo['igual'] === 0 && $tAmbosVaziosResumo['unidadesAMais'] === 0,
    ],
    [
        'nome'   => 'Saldo ausente sozinho: [\'X-1\' => null] vs []',
        'passou' => count($tSaldoAusenteSoz) === 1
            && $tSaldoAusenteSoz[0]['categoria'] === 'saldo_ausente'
            && $tSaldoAusenteSoz[0]['diferenca'] === null,
    ],
    [
        'nome'   => 'A chave \'0\': igual (chave 0 e valor 0 não são vazio)',
        'passou' => count($tChaveZero) === 1 && $tChaveZero[0]['sku'] === '0' && $tChaveZero[0]['categoria'] === 'igual',
    ],
    [
        'nome'   => 'Zeros: [\'9\' => 0] nos dois -> igual, diferença 0',
        'passou' => count($tZeros) === 1 && $tZeros[0]['categoria'] === 'igual' && $tZeros[0]['diferenca'] === 0,
    ],
    [
        'nome'   => 'Mais na contagem: [\'Z\' => 1] vs [\'Z\' => 5] -> divergencia +4',
        'passou' => $tMaisContagem['divergencia'] === 1 && $tMaisContagem['unidadesAMais'] === 4,
    ],
];

$totalTestes = count($testes);
$passaram = count(array_filter($testes, fn(array $t): bool => $t['passou'] === true));
$falharam = $totalTestes - $passaram;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Conciliação de Estoque</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.5; margin: 2rem; color: #222; max-width: 1000px; }
        h1 { border-bottom: 2px solid #222; padding-bottom: 0.4rem; }
        h2 { margin-top: 2rem; color: #1b3b5a; }
        table { border-collapse: collapse; width: 100%; margin-top: 0.6rem; }
        th, td { border: 1px solid #ccc; padding: 7px 10px; text-align: left; }
        th { background: #eef2f6; }
        .cat-igual { background: #dcfce7; color: #166534; font-weight: bold; }
        .cat-divergencia { background: #fef9c3; color: #854d0e; font-weight: bold; }
        .cat-somente_sistema { background: #e0f2fe; color: #075985; font-weight: bold; }
        .cat-somente_contagem { background: #f3e8ff; color: #6b21a8; font-weight: bold; }
        .cat-saldo_ausente { background: #fee2e2; color: #991b1b; font-weight: bold; }
        .resumo-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 0.7rem; margin-top: 0.75rem; }
        .card { border: 1px solid #cbd5e1; background: #f8fafc; padding: 0.7rem; border-radius: 4px; }
        .card strong { display: block; font-size: 0.8rem; color: #475569; }
        .card span { font-size: 1.15rem; font-weight: bold; }
        .ok { color: #166534; font-weight: bold; }
        .falhou { color: #991b1b; font-weight: bold; }
        pre { background: #0f172a; color: #e2e8f0; padding: 1rem; border-radius: 4px; overflow-x: auto; font-size: 0.85rem; }
    </style>
</head>
<body>
    <h1>Conciliação de Estoque e Armadilha das Chaves </h1>

   
    <section>
        <h2> Tabela de conciliação (ordem strcmp)</h2>
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Saldo no sistema</th>
                    <th>Contagem</th>
                    <th>Diferença</th>
                    <th>Categoria</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itensConciliados as $item): ?>
                    <?php
                    $categoria = (string) $item['categoria'];
                    $classeCat = 'cat-' . preg_replace('/[^a-z0-9_-]/', '', $categoria);
                    $txtSistema = $item['sistema'] === null
                        ? ($categoria === 'saldo_ausente' ? '(sem saldo)' : '—')
                        : (string) $item['sistema'];
                    $txtContagem = $item['contagem'] === null ? '—' : (string) $item['contagem'];
                    $txtDiferenca = formatarDiferenca($item['diferenca']);
                    ?>
                    <tr>
                        <td><code><?= e($item['sku']) ?></code></td>
                        <td><?= e($txtSistema) ?></td>
                        <td><?= e($txtContagem) ?></td>
                        <td><?= e($txtDiferenca) ?></td>
                        <td class="<?= e($classeCat) ?>"><?= e($categoria) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

   
    <section>
        <h2> Resumo da conciliação</h2>
        <div class="resumo-grid">
            <div class="card"><strong>igual</strong><span><?= e($resumo['igual']) ?></span></div>
            <div class="card"><strong>divergencia</strong><span><?= e($resumo['divergencia']) ?></span></div>
            <div class="card"><strong>somente_sistema</strong><span><?= e($resumo['somente_sistema']) ?></span></div>
            <div class="card"><strong>somente_contagem</strong><span><?= e($resumo['somente_contagem']) ?></span></div>
            <div class="card"><strong>saldo_ausente</strong><span><?= e($resumo['saldo_ausente']) ?></span></div>
            <div class="card"><strong>Unidades a mais</strong><span><?= e($resumo['unidadesAMais']) ?></span></div>
            <div class="card"><strong>Unidades a menos</strong><span><?= e($resumo['unidadesAMenos']) ?></span></div>
        </div>

        <h3>Ajustes sugeridos (divergências ordenadas por maior ajuste absoluto)</h3>
        <ul>
            <?php foreach ($ajustesSugeridos as $aj): ?>
                <li>SKU <code><?= e($aj['sku']) ?></code>: ajuste de <strong><?= e(formatarDiferenca((int) $aj['ajuste'])) ?></strong></li>
            <?php endforeach; ?>
        </ul>

        <h3>Alertas de SKUs parecidos (zeros à esquerda)</h3>
        <ul>
            <?php foreach ($gruposParecidos as $grupo): ?>
                <li>Grupo: <code><?= e(implode(', ', $grupo)) ?></code></li>
            <?php endforeach; ?>
        </ul>
    </section>


    <section>
        <h2> Laboratório de chaves (L1 a L7)</h2>
        <pre><?= e($saidaLab) ?></pre>
    </section>

   
    <section>
        <h2> Testes</h2>
        <p>
            Resumo: <strong><?= e($passaram) ?>/<?= e($totalTestes) ?> OK</strong>
            (<?= e($falharam) ?> falharam).
        </p>
        <table>
            <thead>
                <tr>
                    <th>Conjunto de teste</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($testes as $t): ?>
                    <tr>
                        <td><?= e($t['nome']) ?></td>
                        <td class="<?= $t['passou'] ? 'ok' : 'falhou' ?>">
                            <?= $t['passou'] ? 'OK' : 'FALHOU' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</body>
</html>