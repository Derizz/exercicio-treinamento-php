<?php

declare(strict_types=1);


// entradas de teste (A..G) e regras exigidas


$textoA = <<<TXT
# Contatos para importar (formato: nome; e-mail; telefone; cidade)
maria da silva; Maria.Silva@Example.com; (11) 98765-4321; são paulo

JOSÉ   DOS  SANTOS;jose.santos@example.com;11 3456-7890;Belo Horizonte
ana paula;ana.paula@example;(21) 99999-0000;Rio de Janeiro
João Pedro; joao.pedro@example.com; 12345; Curitiba
luiza; luiza@example.com; (31) 91234-5678;
maria da silva; MARIA.SILVA@EXAMPLE.COM; (11) 98765-4321; São Paulo
# linha de comentário no meio
carlos eduardo; carlos@example.com; 11 98888-7777
b; bia@example.com; (41) 3333-4444; Londrina
   
Édson Filho; edson.filho@example.com; (62) 3232-1010; Goiânia
fernanda lima; fernanda.lima@example.com; (85) 98765-0000; Fortaleza; extra
TXT;

$textoWindows = str_replace("\n", "\r\n", $textoA);

$textoMac = str_replace("\n", "\r", $textoA);

$textoB = <<<TXT
a; ana@x.com; 11 99999-0000; Rio
ana souza; ANA@x.com; 11 99999-0000; rio de janeiro
Ana Souza; ana@X.com; 1133334444;
TXT;

$textoC = <<<TXT
# Apenas comentários e linhas em branco
   
# Outra linha comentada

TXT;

$textoD = '';

$textoE = $textoA . "\n";

$entradasF = [
    '(11) 3456-7890',
    '(11) 98765-4321',
    '(11) 9876a-4321',
];

$nomesG = [
    'ana da silva',
    'E MARIA',
    'da',
    'maria',
    'jose',
];
 
// funções auxiliares de normalização, ordenação e busca

function semAcentos(string $texto): string
{
    $minusculo = mb_strtolower($texto, 'UTF-8');

    $mapa = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c',
        'ñ' => 'n',
    ];

    return strtr($minusculo, $mapa);
}

function tituloComParticulas(string $texto): string
{
    $limpo = preg_replace('/\s+/u', ' ', trim($texto)) ?? '';

    if ($limpo === '') {
        return '';
    }

    $minusculo = mb_strtolower($limpo, 'UTF-8');
    $palavras = explode(' ', $minusculo);
    $particulas = ['da', 'de', 'do', 'das', 'dos', 'e'];

    $formatadas = [];
    foreach ($palavras as $indice => $palavra) {
        if ($indice > 0 && in_array($palavra, $particulas, true)) {
            $formatadas[] = $palavra;
            continue;
        }

        $formatadas[] = mb_convert_case($palavra, MB_CASE_TITLE, 'UTF-8');
    }

    return implode(' ', $formatadas);
}

function normalizarEmail(string $email): string
{
    return mb_strtolower(trim($email), 'UTF-8');
}

function normalizarTelefone(string $telefone): ?string
{
    $limpo = trim($telefone);

    if ($limpo === '' || preg_match('/^[0-9\s().-]+$/D', $limpo) !== 1) {
        return null;
    }

    $digitos = preg_replace('/\D+/', '', $limpo) ?? '';
    $qtdDigitos = strlen($digitos);

    if ($qtdDigitos !== 10 && $qtdDigitos !== 11) {
        return null;
    }

    $ddd = substr($digitos, 0, 2);
    $resto = substr($digitos, 2);

    if ($qtdDigitos === 10) {
        $parte1 = substr($resto, 0, 4);
        $parte2 = substr($resto, 4, 4);
    } else {
        $parte1 = substr($resto, 0, 5);
        $parte2 = substr($resto, 5, 4);
    }

    return sprintf('(%s) %s-%s', $ddd, $parte1, $parte2);
}

function separarLinhas(string $texto): array
{
    $aparado = trim($texto);

    if ($aparado === '') {
        return [
            'linhas'    => [],
            'ignoradas' => 0,
        ];
    }

    $brutas = preg_split('/\R/', $texto);
    if ($brutas === false) {
        return [
            'linhas'    => [],
            'ignoradas' => 0,
        ];
    }

    $linhas = [];
    $ignoradas = 0;

    foreach ($brutas as $indiceZero => $linhaBruta) {
        $numeroLinha = $indiceZero + 1;
        $trimLinha = trim($linhaBruta);

        if ($trimLinha === '' || str_starts_with($trimLinha, '#')) {
            $ignoradas++;
            continue;
        }

        $linhas[] = [
            'numero' => $numeroLinha,
            'texto'  => $trimLinha,
        ];
    }

    return [
        'linhas'    => $linhas,
        'ignoradas' => $ignoradas,
    ];
}


// processamento de cada linha, validação e normalização dos campos


function processarLinha(array $linha, array $emailsVistos): array
{
    $numeroLinha = (int) ($linha['numero'] ?? 0);
    $textoLinha = trim((string) ($linha['texto'] ?? ''));
    $partes = array_map('trim', explode(';', $textoLinha));
    $qtdCampos = count($partes);

    // Campos
    if ($qtdCampos !== 4) {
        return [
            'ok'       => false,
            'motivo'   => 'campos',
            'mensagem' => sprintf('Esperados 4 campos; encontrados %d.', $qtdCampos),
        ];
    }

    [$nomeBruto, $emailBruto, $telefoneBruto, $cidadeBruta] = $partes;

    // Nome
    $nomeNormalizado = tituloComParticulas($nomeBruto);
    $tamanhoNome = mb_strlen($nomeNormalizado, 'UTF-8');
    if ($tamanhoNome < 2 || $tamanhoNome > 80) {
        return [
            'ok'       => false,
            'motivo'   => 'nome',
            'mensagem' => 'Nome deve ter de 2 a 80 caracteres.',
        ];
    }

    // E-mail
    $emailNormalizado = normalizarEmail($emailBruto);
    if (filter_var($emailNormalizado, FILTER_VALIDATE_EMAIL) === false) {
        return [
            'ok'       => false,
            'motivo'   => 'email',
            'mensagem' => 'E-mail inválido.',
        ];
    }

    // Telefone
    $telefoneFormatado = normalizarTelefone($telefoneBruto);
    if ($telefoneFormatado === null) {
        return [
            'ok'       => false,
            'motivo'   => 'telefone',
            'mensagem' => 'Telefone deve ter 10 ou 11 dígitos (com DDD).',
        ];
    }

    // Duplicado
    if (isset($emailsVistos[$emailNormalizado])) {
        $linhaAnterior = (int) $emailsVistos[$emailNormalizado];

        return [
            'ok'       => false,
            'motivo'   => 'duplicado',
            'mensagem' => sprintf('E-mail já importado na linha %d.', $linhaAnterior),
        ];
    }

   
    $cidadeNormalizada = tituloComParticulas($cidadeBruta);
    if ($cidadeNormalizada === '') {
        $cidadeNormalizada = 'não informada';
    }

    return [
        'ok'      => true,
        'contato' => [
            'linha'    => $numeroLinha,
            'nome'     => $nomeNormalizado,
            'email'    => $emailNormalizado,
            'telefone' => $telefoneFormatado,
            'cidade'   => $cidadeNormalizada,
        ],
    ];
}

function importarContatos(string $texto): array
{
    $separacao = separarLinhas($texto);
    $linhas = $separacao['linhas'];
    $ignoradas = (int) $separacao['ignoradas'];

    $aceitos = [];
    $rejeitados = [];
    $emailsVistos = [];

    $porMotivo = [
        'campos'    => 0,
        'nome'      => 0,
        'email'     => 0,
        'telefone'  => 0,
        'duplicado' => 0,
    ];

    foreach ($linhas as $linha) {
        $resultado = processarLinha($linha, $emailsVistos);
        $numeroLinha = (int) ($linha['numero'] ?? 0);

        if ($resultado['ok'] === true) {
            $contato = $resultado['contato'];
            $emailsVistos[(string) $contato['email']] = $numeroLinha;
            $aceitos[] = $contato;
            continue;
        }

        $motivo = (string) ($resultado['motivo'] ?? 'campos');
        if (array_key_exists($motivo, $porMotivo)) {
            $porMotivo[$motivo]++;
        }

        $rejeitados[] = [
            'linha'    => $numeroLinha,
            'motivo'   => $motivo,
            'mensagem' => (string) ($resultado['mensagem'] ?? ''),
            'texto'    => trim((string) ($linha['texto'] ?? '')),
        ];
    }

    return [
        'aceitos'    => $aceitos,
        'rejeitados' => $rejeitados,
        'ignoradas'  => $ignoradas,
        'porMotivo'  => $porMotivo,
    ];
}

function ordenarContatos(array $contatos): array
{
    $copia = $contatos;

    usort(
        $copia,
        fn(array $a, array $b): int => strcmp(
            semAcentos((string) ($a['nome'] ?? '')),
            semAcentos((string) ($b['nome'] ?? ''))
        )
    );

    return $copia;
}

function buscarContatos(array $contatos, string $termo): array
{
    $termoLimpo = semAcentos($termo);

    if ($termoLimpo === '') {
        return array_values($contatos);
    }

    return array_values(array_filter(
        $contatos,
        function (array $contato) use ($termoLimpo): bool {
            $alvo = semAcentos(implode(' ', [
                (string) ($contato['nome'] ?? ''),
                (string) ($contato['email'] ?? ''),
                (string) ($contato['cidade'] ?? ''),
            ]));

            return str_contains($alvo, $termoLimpo);
        }
    ));
}


// auxiliar de escape para HTML (XSS) e conversão de tipos

function e(string|int|float|bool|null $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$importacaoA = importarContatos($textoA);
$importacaoWindows = importarContatos($textoWindows);
$importacaoMac = importarContatos($textoMac);

$aceitosOrdenados = ordenarContatos($importacaoA['aceitos']);
$identicosQuebras = ($importacaoA === $importacaoWindows) && ($importacaoA === $importacaoMac);

$termosBusca = ['jose', 'SÃO', 'sao paulo', 'example.com', 'goiania', 'DOS', 'xyz', '', '   '];

// testes de importação, normalização e ordenação
$resB = importarContatos($textoB);
$resC = importarContatos($textoC);
$resD = importarContatos($textoD);
$resE = importarContatos($textoE);

$formatadosG = array_map(
    fn(string $n): string => tituloComParticulas($n),
    $nomesG
);

$casosTeste = [
    [
        'nome'   => 'Entrada A: 4 aceitos, 6 rejeitados, 4 ignoradas',
        'passou' => count($importacaoA['aceitos']) === 4
            && count($importacaoA['rejeitados']) === 6
            && $importacaoA['ignoradas'] === 4
            && $importacaoA['porMotivo'] === [
                'campos'    => 2,
                'nome'      => 1,
                'email'     => 1,
                'telefone'  => 1,
                'duplicado' => 1,
            ],
    ],
    [
        'nome'   => 'Entrada A: ordem sem acentos coloca Édson Filho primeiro',
        'passou' => array_column($aceitosOrdenados, 'nome') === [
            'Édson Filho',
            'José dos Santos',
            'Luiza',
            'Maria da Silva',
        ],
    ],
    [
        'nome'   => 'Quebras de linha \n, \r\n e \r produzem resultado idêntico (===)',
        'passou' => $identicosQuebras,
    ],
    [
        'nome'   => 'Entrada B: 1 aceito (linha 2), linha 1 rejeitada (nome) não conta como vista',
        'passou' => count($resB['aceitos']) === 1
            && (int) $resB['aceitos'][0]['linha'] === 2
            && (string) $resB['aceitos'][0]['cidade'] === 'Rio de Janeiro'
            && count($resB['rejeitados']) === 2
            && (string) $resB['rejeitados'][0]['motivo'] === 'nome'
            && (string) $resB['rejeitados'][1]['motivo'] === 'duplicado'
            && (string) $resB['rejeitados'][1]['mensagem'] === 'E-mail já importado na linha 2.',
    ],
    [
        'nome'   => 'Entrada C: só comentários e vazias -> 0 aceitos, 0 rejeitados, 4 ignoradas',
        'passou' => $resC['aceitos'] === []
            && $resC['rejeitados'] === []
            && $resC['ignoradas'] === 4
            && $resC['porMotivo'] === [
                'campos'    => 0,
                'nome'      => 0,
                'email'     => 0,
                'telefone'  => 0,
                'duplicado' => 0,
            ],
    ],
    [
        'nome'   => 'Entrada D: texto vazio -> tudo zerado e 0 ignoradas',
        'passou' => $resD['aceitos'] === []
            && $resD['rejeitados'] === []
            && $resD['ignoradas'] === 0,
    ],
    [
        'nome'   => 'Entrada E: texto A com quebra final extra -> 5 ignoradas',
        'passou' => count($resE['aceitos']) === 4
            && count($resE['rejeitados']) === 6
            && $resE['ignoradas'] === 5,
    ],
    [
        'nome'   => 'Entrada F: telefones 10 dígitos, 11 dígitos e com letra (null)',
        'passou' => normalizarTelefone($entradasF[0]) === '(11) 3456-7890'
            && normalizarTelefone($entradasF[1]) === '(11) 98765-4321'
            && normalizarTelefone($entradasF[2]) === null,
    ],
    [
        'nome'   => 'Entrada G: partículas e "da" (2 caracteres -> Da)',
        'passou' => $formatadosG === ['Ana da Silva', 'E Maria', 'Da', 'Maria', 'Jose'],
    ],
];

$totalTestes = count($casosTeste);
$testesPassaram = count(array_filter($casosTeste, fn(array $t): bool => $t['passou'] === true));
$testesFalharam = $totalTestes - $testesPassaram;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Importador de Contatos</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.5; margin: 2rem; color: #222; max-width: 1000px; }
        h1 { border-bottom: 2px solid #222; padding-bottom: 0.4rem; }
        h2 { margin-top: 2rem; color: #1a3b5c; }
        table { border-collapse: collapse; width: 100%; margin-top: 0.6rem; }
        th, td { border: 1px solid #ccc; padding: 7px 10px; text-align: left; }
        th { background: #eef2f6; }
        .resumo-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem; margin-top: 0.75rem; }
        .card { border: 1px solid #d0d7de; background: #f8fafc; padding: 0.75rem; border-radius: 4px; }
        .card strong { display: block; font-size: 0.85rem; color: #555; }
        .card span { font-size: 1.2rem; font-weight: bold; }
        .ok { color: #166534; font-weight: bold; }
        .falhou { color: #991b1b; font-weight: bold; }
        .box { background: #fafafa; border: 1px solid #ddd; padding: 0.9rem 1.1rem; border-radius: 4px; margin-top: 0.6rem; }
    </style>
</head>
<body>
    <h1>Importador de Contatos a partir de Texto Colado </h1>


    <section>
        <h2>Resumo da importação (Entrada A)</h2>
        <div class="resumo-grid">
            <div class="card"><strong>Aceitos</strong><span><?= e(count($importacaoA['aceitos'])) ?></span></div>
            <div class="card"><strong>Rejeitados</strong><span><?= e(count($importacaoA['rejeitados'])) ?></span></div>
            <div class="card"><strong>Linhas ignoradas</strong><span><?= e($importacaoA['ignoradas']) ?></span></div>
        </div>

        <div class="box">
            <strong>Contagem por motivo de recusa:</strong>
            <ul>
                <?php foreach ($importacaoA['porMotivo'] as $motivo => $qtd): ?>
                    <li><code><?= e((string) $motivo) ?></code>: <?= e($qtd) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

  
    <section>
        <h2>Contatos aceitos (ordenados por nome sem acentos)</h2>
        <table>
            <thead>
                <tr>
                    <th>Linha</th>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Cidade</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($aceitosOrdenados as $contato): ?>
                    <tr>
                        <td><?= e($contato['linha']) ?></td>
                        <td><?= e($contato['nome']) ?></td>
                        <td><?= e($contato['email']) ?></td>
                        <td><?= e($contato['telefone']) ?></td>
                        <td><?= e($contato['cidade']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>


    <section>
        <h2> Linhas rejeitadas</h2>
        <table>
            <thead>
                <tr>
                    <th>Linha</th>
                    <th>Motivo</th>
                    <th>Mensagem</th>
                    <th>Texto original</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($importacaoA['rejeitados'] as $rejeitado): ?>
                    <tr>
                        <td><?= e($rejeitado['linha']) ?></td>
                        <td><code><?= e($rejeitado['motivo']) ?></code></td>
                        <td><?= e($rejeitado['mensagem']) ?></td>
                        <td><code><?= e($rejeitado['texto']) ?></code></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2> Busca nos contatos aceitos</h2>
        <table>
            <thead>
                <tr>
                    <th>Termo buscado</th>
                    <th>Contatos encontrados</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($termosBusca as $termo): ?>
                    <?php
                    $encontrados = buscarContatos($importacaoA['aceitos'], $termo);
                    $nomes = array_map(
                        fn(array $c): string => (string) $c['nome'],
                        $encontrados
                    );
                    $rotuloTermo = $termo === '' ? '(vazio)' : ($termo === '   ' ? '(apenas espaços)' : $termo);
                    ?>
                    <tr>
                        <td><code><?= e($rotuloTermo) ?></code></td>
                        <td><?= $nomes !== [] ? e(implode(', ', $nomes)) : 'nenhum' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>


    <section>
        <h2> Prova das quebras de linha (\n, \r\n e \r)</h2>
        <p>
            O resultado de <code>importarContatos()</code> é idêntico (<code>===</code>) para
            <code>$textoA</code> (\n), <code>$textoWindows</code> (\r\n) e <code>$textoMac</code> (\r)?
            <strong><?= $identicosQuebras ? 'Sim, idêntico em todos os formatos.' : 'Não, houve diferença.' ?></strong>
        </p>
    </section>

    <section>
        <h2> Testes</h2>
        <p>
            Resumo: <strong><?= e($testesPassaram) ?>/<?= e($totalTestes) ?> OK</strong>
            (<?= e($testesFalharam) ?> falharam).
        </p>

        <table>
            <thead>
                <tr>
                    <th>Teste</th>
                    <th>Status</th>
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
    </section>
</body>
</html>