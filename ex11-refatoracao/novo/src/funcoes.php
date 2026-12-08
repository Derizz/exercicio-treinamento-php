<?php
declare(strict_types=1);

function e(string|int|float|null $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function escolherIdioma(array $origem, array $permitidos, string $padrao): string
{
    if (!array_key_exists('lang', $origem) || !is_string($origem['lang'])) {
        return $padrao;
    }

    $idioma = $origem['lang'];
    return in_array($idioma, $permitidos, true) ? $idioma : $padrao;
}

function url(string $pagina, string $idioma, string $padrao, array $extra = []): string
{
    $query = [];

    if ($idioma !== $padrao) {
        $query['lang'] = $idioma;
    }

    foreach ($extra as $chave => $valor) {
        if (is_string($chave) && (is_string($valor) || is_int($valor) || is_float($valor))) {
            $query[$chave] = $valor;
        }
    }

    if ($query === []) {
        return $pagina;
    }

    return $pagina . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function t(string $chave, string $idioma, array $textos): string
{
    if (isset($textos[$idioma][$chave]) && is_string($textos[$idioma][$chave])) {
        return $textos[$idioma][$chave];
    }

    if (isset($textos['pt'][$chave]) && is_string($textos['pt'][$chave])) {
        return $textos['pt'][$chave];
    }

    return $chave;
}

function formatarPreco(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function lerTextoPost(array $origem, string $chave, int $max): array
{
    if (!array_key_exists($chave, $origem) || !is_string($origem[$chave])) {
        return ['valor' => '', 'longa' => false];
    }

    $texto = trim($origem[$chave]);
    if ($texto === '') {
        return ['valor' => '', 'longa' => false];
    }

    if (mb_strlen($texto, 'UTF-8') > $max) {
        return ['valor' => '', 'longa' => true];
    }

    return ['valor' => $texto, 'longa' => false];
}