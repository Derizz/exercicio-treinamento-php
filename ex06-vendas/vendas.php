<?php

declare(strict_types=1);


// DADOS


$vendas = [
    ['id' => 1,  'cliente' => 'Ana',   'produto' => 'Cidre',        'categoria' => 'Bebidas',   'valor' => 56.70, 'qtd' => 3, 'data' => '2026-09-03', 'pago' => true],
    ['id' => 2,  'cliente' => 'Bruno', 'produto' => 'Confiture',    'categoria' => 'Mercearia', 'valor' => 28.00, 'qtd' => 2, 'data' => '2026-09-14', 'pago' => true],
    ['id' => 3,  'cliente' => 'Ana',   'produto' => 'Miel',         'categoria' => 'Mercearia', 'valor' => 64.00, 'qtd' => 2, 'data' => '2026-09-21', 'pago' => false],
    ['id' => 4,  'cliente' => 'Carla', 'produto' => 'Jus de pomme', 'categoria' => 'Bebidas',   'valor' => 37.50, 'qtd' => 3, 'data' => '2026-10-02', 'pago' => true],
    ['id' => 5,  'cliente' => 'Bruno', 'produto' => 'Cidre',        'categoria' => 'Bebidas',   'valor' => 94.50, 'qtd' => 5, 'data' => '2026-10-05', 'pago' => true],
    ['id' => 6,  'cliente' => 'Diego', 'produto' => 'Épices',       'categoria' => 'Mercearia', 'valor' => 13.80, 'qtd' => 2, 'data' => '2026-10-11', 'pago' => false],
    ['id' => 7,  'cliente' => 'Carla', 'produto' => 'Tisane',       'categoria' => 'Bebidas',   'valor' => 22.60, 'qtd' => 2, 'data' => '2026-10-19', 'pago' => true],
    ['id' => 8,  'cliente' => 'Ana',   'produto' => 'Pâté',         'categoria' => 'Frios',     'valor' => 63.00, 'qtd' => 3, 'data' => '2026-10-27', 'pago' => true],
    ['id' => 9,  'cliente' => 'Elisa', 'produto' => 'Moutarde',     'categoria' => 'Mercearia', 'valor' => 15.00, 'qtd' => 2, 'data' => '2026-11-04', 'pago' => true],
    ['id' => 10, 'cliente' => 'Diego', 'produto' => 'Pâté',         'categoria' => 'Frios',     'valor' => 42.00, 'qtd' => 2, 'data' => '2026-11-08', 'pago' => true],
    ['id' => 11, 'cliente' => 'Bruno', 'produto' => 'Jus de pomme', 'categoria' => 'Bebidas',   'valor' => 25.00, 'qtd' => 2, 'data' => '2026-11-15', 'pago' => false],
    ['id' => 12, 'cliente' => 'Elisa', 'produto' => 'Cidre',        'categoria' => 'Bebidas',   'valor' => 37.80, 'qtd' => 2, 'data' => '2026-11-22', 'pago' => true],
];


// FUNÇÕES


function vendasPagas(array $vendas): array
{
    return array_values(array_filter(
        $vendas,
        fn(array $venda): bool => ($venda['pago'] ?? false) === true
    ));
}

function somarValores(array $vendas): float
{
    if ($vendas === []) {
        return 0.0;
    }

    $valores = array_map(
        fn($v): float => (float) $v,
        array_column($vendas, 'valor')
    );

    return round(array_sum($valores), 2);
}

function totaisPor(array $vendas, string $campo): array
{
    if ($vendas === []) {
        return [];
    }

    $acumulado = [];

    foreach ($vendas as $venda) {
        $chave = (string) ($venda[$campo] ?? '');
        $valor = (float) ($venda['valor'] ?? 0.0);
        $acumulado[$chave] = ($acumulado[$chave] ?? 0.0) + $valor;
    }

    $totais = [];
    foreach ($acumulado as $chave => $soma) {
        $totais[(string) $chave] = round((float) $soma, 2);
    }

    uksort(
        $totais,
        fn(string $a, string $b): int => ($totais[$b] <=> $totais[$a]) ?: strcmp($a, $b)
    );

    return $totais;
}

function maioresTotais(array $totais, int $quantidade): array
{
    if ($quantidade <= 0 || $totais === []) {
        return [];
    }

    return array_slice($totais, 0, $quantidade, true);
}

function totaisPorMes(array $vendas): array
{
    if ($vendas === []) {
        return [];
    }

    $acumulado = [];

    foreach ($vendas as $venda) {
        $data = (string) ($venda['data'] ?? '');
        $mes = substr($data, 0, 7);
        $valor = (float) ($venda['valor'] ?? 0.0);
        $acumulado[$mes] = ($acumulado[$mes] ?? 0.0) + $valor;
    }

    $porMes = [];
    foreach ($acumulado as $mes => $soma) {
        $porMes[(string) $mes] = round((float) $soma, 2);
    }

    ksort($porMes, SORT_STRING);

    return $porMes;
}

function ordenarVendas(array $vendas, string $campo, bool $decrescente = false): array
{
    $copia = $vendas;

    usort(
        $copia,
        function (array $a, array $b) use ($campo, $decrescente): int {
            $valA = $a[$campo] ?? null;
            $valB = $b[$campo] ?? null;
            $cmp = $valA <=> $valB;

            return $decrescente ? -$cmp : $cmp;
        }
    );

    return $copia;
}

function ordenarPorClienteEDataDesc(array $vendas): array
{
    $copia = $vendas;

    usort(
        $copia,
        fn(array $a, array $b): int => [
            (string) ($a['cliente'] ?? ''),
            (string) ($b['data'] ?? ''),
        ] <=> [
            (string) ($b['cliente'] ?? ''),
            (string) ($a['data'] ?? ''),
        ]
    );

    return $copia;
}

function clientesUnicos(array $vendas): array
{
    if ($vendas === []) {
        return [];
    }

    $clientes = array_map(
        fn($c): string => (string) $c,
        array_column($vendas, 'cliente')
    );

    return array_values(array_unique($clientes, SORT_STRING));
}

function quantidadePorProduto(array $vendas): array
{
    if ($vendas === []) {
        return [];
    }

    $acumulado = [];

    foreach ($vendas as $venda) {
        $produto = (string) ($venda['produto'] ?? '');
        $qtd = (int) ($venda['qtd'] ?? 0);
        $acumulado[$produto] = ($acumulado[$produto] ?? 0) + $qtd;
    }

    uksort(
        $acumulado,
        fn(string $a, string $b): int => ($acumulado[$b] <=> $acumulado[$a]) ?: strcmp($a, $b)
    );

    return $acumulado;
}

function paginar(array $lista, int $pagina, int $porPagina): array
{
    $itensPorPagina = $porPagina < 1 ? 1 : $porPagina;
    $totalItens = count($lista);

    if ($totalItens === 0) {
        return [
            'itens'        => [],
            'pagina'       => 1,
            'totalPaginas' => 0,
        ];
    }

    $totalPaginas = (int) ceil($totalItens / $itensPorPagina);
    $paginaAjustada = $pagina;

    if ($paginaAjustada < 1) {
        $paginaAjustada = 1;
    } elseif ($paginaAjustada > $totalPaginas) {
        $paginaAjustada = $totalPaginas;
    }

    $offset = ($paginaAjustada - 1) * $itensPorPagina;
    $itens = array_values(array_slice($lista, $offset, $itensPorPagina));

    return [
        'itens'        => $itens,
        'pagina'       => $paginaAjustada,
        'totalPaginas' => $totalPaginas,
    ];
}

function resumoGeral(array $vendas): array
{
    $quantidade = count($vendas);
    $pagasLista = vendasPagas($vendas);
    $pendentesLista = array_values(array_filter(
        $vendas,
        fn(array $venda): bool => ($venda['pago'] ?? false) !== true
    ));

    $pagas = count($pagasLista);
    $pendentes = count($pendentesLista);

    $totalGeral = somarValores($vendas);
    $totalPago = somarValores($pagasLista);
    $totalPendente = somarValores($pendentesLista);

    $ticketMedio = null;
    $maiorVendaPaga = null;
    $menorVendaPaga = null;

    if ($pagas > 0) {
        $ticketMedio = round($totalPago / $pagas, 2);

        $ordenadasPorValor = ordenarVendas($pagasLista, 'valor', false);
        $menorValor = (float) $ordenadasPorValor[0]['valor'];
        $maiorValor = (float) $ordenadasPorValor[$pagas - 1]['valor'];

        foreach ($pagasLista as $vendaPaga) {
            if ($menorVendaPaga === null && (float) $vendaPaga['valor'] === $menorValor) {
                $menorVendaPaga = $vendaPaga;
            }
            if ($maiorVendaPaga === null && (float) $vendaPaga['valor'] === $maiorValor) {
                $maiorVendaPaga = $vendaPaga;
            }
        }
    }

    return [
        'quantidade'     => $quantidade,
        'pagas'          => $pagas,
        'pendentes'      => $pendentes,
        'totalGeral'     => $totalGeral,
        'totalPago'      => $totalPago,
        'totalPendente'  => $totalPendente,
        'ticketMedio'    => $ticketMedio,
        'maiorVendaPaga' => $maiorVendaPaga,
        'menorVendaPaga' => $menorVendaPaga,
    ];
}

// ============================================================================
// AUXILIARES DE APRESENTAÇÃO
// ============================================================================

function e(string|int|float|bool|null $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function moeda(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}


// cálculos e filtragens iniciais

$pagas = vendasPagas($vendas);
$pendentes = array_values(array_filter(
    $vendas,
    fn(array $v): bool => ($v['pago'] ?? false) !== true
));

$resumo = resumoGeral($vendas);
$totaisCategoriaPagas = totaisPor($pagas, 'categoria');
$top3ClientesPagos = maioresTotais(totaisPor($pagas, 'cliente'), 3);
$totaisMesPagas = totaisPorMes($pagas);
$clientesPendentes = clientesUnicos($pendentes);
$qtdsProduto = quantidadePorProduto($vendas);

$ordenadasValorDesc = ordenarVendas($vendas, 'valor', true);
$paginaPedida = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
$paginacaoValorDesc = paginar($ordenadasValorDesc, $paginaPedida, 5);

$ordenadasClienteData = ordenarPorClienteEDataDesc($vendas);


// teste e laboratório de chaves
// Testes com outras listas
$resumoVazia = resumoGeral([]);
$pagVazia = paginar([], 1, 5);

$listaUmaVenda = [$vendas[0]];
$resumoUmaVenda = resumoGeral($listaUmaVenda);
$pagUmaVenda = paginar($listaUmaVenda, 1, 5);

$listaSoPendentes = array_values(array_filter(
    $vendas,
    fn(array $v): bool => in_array((int) $v['id'], [3, 6, 11], true)
));
$resumoSoPendentes = resumoGeral($listaSoPendentes);

$p1 = paginar($ordenadasValorDesc, 1, 5);
$p3 = paginar($ordenadasValorDesc, 3, 5);
$p0 = paginar($ordenadasValorDesc, 0, 5);
$p99 = paginar($ordenadasValorDesc, 99, 5);
$p1Por0 = paginar($ordenadasValorDesc, 1, 0);

$ids = fn(array $itens): array => array_map(fn($x): int => (int) $x, array_column($itens, 'id'));

$casosTeste = [
    [
        'nome'    => 'Lista vazia: resumo e paginação',
        'passou'  => $resumoVazia['quantidade'] === 0
            && $resumoVazia['totalGeral'] === 0.0
            && $resumoVazia['ticketMedio'] === null
            && $resumoVazia['maiorVendaPaga'] === null
            && $resumoVazia['menorVendaPaga'] === null
            && totaisPor([], 'categoria') === []
            && maioresTotais([], 3) === []
            && totaisPorMes([]) === []
            && clientesUnicos([]) === []
            && quantidadePorProduto([]) === []
            && ordenarVendas([], 'valor') === []
            && $pagVazia['itens'] === []
            && $pagVazia['pagina'] === 1
            && $pagVazia['totalPaginas'] === 0,
    ],
    [
        'nome'    => 'Uma venda (id 1): resumo e paginação',
        'passou'  => $resumoUmaVenda['pagas'] === 1
            && $resumoUmaVenda['ticketMedio'] === 56.70
            && $resumoUmaVenda['maiorVendaPaga'] === $listaUmaVenda[0]
            && $resumoUmaVenda['menorVendaPaga'] === $listaUmaVenda[0]
            && $pagUmaVenda['totalPaginas'] === 1,
    ],
    [
        'nome'    => 'Só pendentes (ids 3, 6, 11): resumo',
        'passou'  => $resumoSoPendentes['pagas'] === 0
            && $resumoSoPendentes['ticketMedio'] === null
            && $resumoSoPendentes['maiorVendaPaga'] === null
            && $resumoSoPendentes['menorVendaPaga'] === null
            && $resumoSoPendentes['totalPendente'] === 102.80,
    ],
    [
        'nome'    => 'paginar($lista, 1, 5)',
        'passou'  => count($p1['itens']) === 5 && $p1['pagina'] === 1 && $p1['totalPaginas'] === 3,
    ],
    [
        'nome'    => 'paginar($lista, 3, 5)',
        'passou'  => $ids($p3['itens']) === [9, 6] && $p3['pagina'] === 3,
    ],
    [
        'nome'    => 'paginar($lista, 0, 5) -> como página 1',
        'passou'  => $p0['pagina'] === 1 && $ids($p0['itens']) === $ids($p1['itens']),
    ],
    [
        'nome'    => 'paginar($lista, 99, 5) -> como página 3',
        'passou'  => $p99['pagina'] === 3 && $ids($p99['itens']) === $ids($p3['itens']),
    ],
    [
        'nome'    => 'paginar($lista, 1, 0) -> 1 item, pág 1, 12 págs',
        'passou'  => count($p1Por0['itens']) === 1 && $p1Por0['pagina'] === 1 && $p1Por0['totalPaginas'] === 12,
    ],
    [
        'nome'    => 'Imutabilidade de $vendas após ordenações',
        'passou'  => $ids($vendas) === [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
    ],
];

$totalTestes = count($casosTeste);
$testesOk = count(array_filter($casosTeste, fn(array $t): bool => $t['passou'] === true));
$testesFalhos = $totalTestes - $testesOk;

// laboratório de chaves (L1 a L4)
$l1 = array_keys(array_filter($vendas, fn(array $v): bool => $v['pago'] === true));
$l2 = array_keys(vendasPagas($vendas));

$copiaClientes = array_column($vendas, 'cliente');
$retornoSort = sort($copiaClientes);

$l4 = array_keys(array_unique(array_column($vendas, 'cliente')));

ob_start();
echo "L1 array_keys(array_filter(\$vendas, ...pagas...)):\n";
var_dump($l1);
echo "\nL2 array_keys(vendasPagas(\$vendas)):\n";
var_dump($l2);
echo "\nL3 \$r = sort(\$copia); var_dump(\$r) e \$copia:\n";
var_dump($retornoSort);
var_dump($copiaClientes);
echo "\nL4 array_keys(array_unique(array_column(\$vendas, 'cliente'))):\n";
var_dump($l4);
$saidaLaboratorio = (string) ob_get_clean();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Relatório de Vendas</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.5; margin: 2rem; color: #222; max-width: 980px; }
        h1 { border-bottom: 2px solid #222; padding-bottom: 0.4rem; }
        h2 { margin-top: 2rem; color: #1b3b5a; }
        table { border-collapse: collapse; width: 100%; margin-top: 0.6rem; }
        th, td { border: 1px solid #ccc; padding: 7px 10px; text-align: left; }
        th { background: #eef2f6; }
        .grid-resumo { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-top: 0.75rem; }
        .card { border: 1px solid #d0d7de; background: #f9fbfd; padding: 0.75rem; border-radius: 4px; }
        .card strong { display: block; font-size: 0.85rem; color: #555; }
        .card span { font-size: 1.15rem; font-weight: bold; }
        .ok { color: #166534; font-weight: bold; }
        .falhou { color: #991b1b; font-weight: bold; }
        pre { background: #1e293b; color: #f8fafc; padding: 1rem; border-radius: 4px; overflow-x: auto; font-size: 0.85rem; }
        .pag-nav { margin-top: 0.75rem; display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .pag-nav a { padding: 4px 10px; border: 1px solid #94a3b8; border-radius: 4px; text-decoration: none; color: #1b3b5a; }
        .pag-nav a.atual { background: #1b3b5a; color: #fff; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Relatório de Vendas </h1>

    <section>
        <h2> Resumo geral</h2>
        <div class="grid-resumo">
            <div class="card"><strong>Total de vendas</strong><span><?= e($resumo['quantidade']) ?></span></div>
            <div class="card"><strong>Pagas / Pendentes</strong><span><?= e($resumo['pagas']) ?> / <?= e($resumo['pendentes']) ?></span></div>
            <div class="card"><strong>Total geral</strong><span><?= e(moeda($resumo['totalGeral'])) ?></span></div>
            <div class="card"><strong>Total pago</strong><span><?= e(moeda($resumo['totalPago'])) ?></span></div>
            <div class="card"><strong>Total pendente</strong><span><?= e(moeda($resumo['totalPendente'])) ?></span></div>
            <div class="card">
                <strong>Ticket médio (pagas)</strong>
                <span><?= $resumo['ticketMedio'] !== null ? e(moeda($resumo['ticketMedio'])) : '—' ?></span>
            </div>
            <div class="card">
                <strong>Maior venda paga</strong>
                <span>
                    <?php if ($resumo['maiorVendaPaga'] !== null): ?>
                        #<?= e($resumo['maiorVendaPaga']['id']) ?> (<?= e($resumo['maiorVendaPaga']['cliente']) ?>, <?= e(moeda((float) $resumo['maiorVendaPaga']['valor'])) ?>)
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </span>
            </div>
            <div class="card">
                <strong>Menor venda paga</strong>
                <span>
                    <?php if ($resumo['menorVendaPaga'] !== null): ?>
                        #<?= e($resumo['menorVendaPaga']['id']) ?> (<?= e($resumo['menorVendaPaga']['cliente']) ?>, <?= e(moeda((float) $resumo['menorVendaPaga']['valor'])) ?>)
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </section>


    <section>
        <h2> Totais por categoria (apenas vendas pagas)</h2>
        <table>
            <thead>
                <tr>
                    <th>Categoria</th>
                    <th>Total pago</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($totaisCategoriaPagas as $categoria => $total): ?>
                    <tr>
                        <td><?= e((string) $categoria) ?></td>
                        <td><?= e(moeda((float) $total)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

   
    <section>
        <h2> Os três maiores clientes (total pago)</h2>
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Total pago</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top3ClientesPagos as $cliente => $total): ?>
                    <tr>
                        <td><?= e((string) $cliente) ?></td>
                        <td><?= e(moeda((float) $total)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

   
    <section>
        <h2> Vendas por mês (apenas pagas)</h2>
        <table>
            <thead>
                <tr>
                    <th>Mês</th>
                    <th>Total pago</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($totaisMesPagas as $mes => $total): ?>
                    <tr>
                        <td><?= e((string) $mes) ?></td>
                        <td><?= e(moeda((float) $total)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>


    <section>
        <h2> Clientes com pagamento pendente (sem repetição)</h2>
        <ul>
            <?php foreach ($clientesPendentes as $cliente): ?>
                <li><?= e($cliente) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>


    <section>
        <h2> Produtos por quantidade vendida (todas as vendas)</h2>
        <table>
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Quantidade</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($qtdsProduto as $produto => $qtd): ?>
                    <tr>
                        <td><?= e((string) $produto) ?></td>
                        <td><?= e($qtd) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>


    <section>
        <h2> Vendas ordenadas por valor (maior para o menor) — Paginação</h2>
        <p>
            Página atual: <strong><?= e($paginacaoValorDesc['pagina']) ?></strong>
            de <strong><?= e($paginacaoValorDesc['totalPaginas']) ?></strong>
            (5 itens por página).
        </p>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Produto</th>
                    <th>Valor</th>
                    <th>Data</th>
                    <th>Situação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($paginacaoValorDesc['itens'] as $venda): ?>
                    <tr>
                        <td><?= e($venda['id']) ?></td>
                        <td><?= e($venda['cliente']) ?></td>
                        <td><?= e($venda['produto']) ?></td>
                        <td><?= e(moeda((float) $venda['valor'])) ?></td>
                        <td><?= e($venda['data']) ?></td>
                        <td><?= $venda['pago'] === true ? 'Pago' : 'Pendente' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($paginacaoValorDesc['totalPaginas'] > 0): ?>
            <nav class="pag-nav" aria-label="Páginas de vendas por valor">
                <?php for ($p = 1; $p <= $paginacaoValorDesc['totalPaginas']; $p++): ?>
                    <a href="?pagina=<?= e($p) ?>" class="<?= $p === $paginacaoValorDesc['pagina'] ? 'atual' : '' ?>">
                        Página <?= e($p) ?>
                    </a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>

    
    <section>
        <h2> Vendas ordenadas por cliente (crescente) e data (decrescente)</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Data</th>
                    <th>Produto</th>
                    <th>Valor</th>
                    <th>Situação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordenadasClienteData as $venda): ?>
                    <tr>
                        <td><?= e($venda['id']) ?></td>
                        <td><?= e($venda['cliente']) ?></td>
                        <td><?= e($venda['data']) ?></td>
                        <td><?= e($venda['produto']) ?></td>
                        <td><?= e(moeda((float) $venda['valor'])) ?></td>
                        <td><?= $venda['pago'] === true ? 'Pago' : 'Pendente' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>


    <section>
        <h2> Testes</h2>
        <p>
            Resumo dos testes: <strong><?= e($testesOk) ?>/<?= e($totalTestes) ?> OK</strong>
            (<?= e($testesFalhos) ?> falhou/falharam).
        </p>

        <table>
            <thead>
                <tr>
                    <th>Caso de teste</th>
                    <th>Resultado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($casosTeste as $teste): ?>
                    <tr>
                        <td><?= e($teste['nome']) ?></td>
                        <td class="<?= $teste['passou'] ? 'ok' : 'falhou' ?>">
                            <?= $teste['passou'] ? 'OK' : 'FALHOU' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Laboratório de chaves (L1 a L4)</h3>
        <pre><?= e($saidaLaboratorio) ?></pre>
    </section>
</body>
</html>