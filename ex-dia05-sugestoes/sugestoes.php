<?php
declare(strict_types=1);

function e(string $valor): string 
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function textoDaMensagem(mixed $codigo): ?string
{
    if ($codigo === 'criada') 
        {
            return 'Sugestão enviada. Obrigado!';
        }
    return null;

}

function lerTexto(array $origem, string $campo): string
{
    $valor = $origem[$campo] ?? '';
    if (!is_string($valor)) {
        return '';
    }

    return trim($valor);
}

function validarSugestao(array $post): array
{
    $nome = lerTexto($post, 'nome');
    $categoria = lerTexto($post, 'categoria');
    $mensagem = lerTexto($post, 'mensagem');

    $erros = [];

    if (mb_strlen($nome, 'UTF-8') > 40) {
        $erros['nome'] = 'O nome deve ter no máximo 40 caracteres.';
    }

    $categoriasValidas = ['infra', 'ensino', 'eventos'];
    if (!in_array($categoria, $categoriasValidas, true)) {
        $erros['categoria'] = 'Escolha uma categoria.';
    }

    if ($mensagem === '') {
        $erros['mensagem'] = 'Escreva a sugestão.';
    } else {
        $tamanhoMensagem = mb_strlen($mensagem, 'UTF-8');
        if ($tamanhoMensagem < 5 || $tamanhoMensagem > 280) {
            $erros['mensagem'] = 'A sugestão deve ter de 5 a 280 caracteres.';
        }
    }

    $nomeFinal = $nome === '' ? 'Anônimo' : $nome;

    return [
        'valores' => [
            'nome' => $nomeFinal,
            'categoria' => $categoria,
            'mensagem' => $mensagem,
        ],
        'erros' => $erros,
    ];
}

function caminhoSugestoes(?string $caminho): string
{
    return $caminho ?? (__DIR__ . '/dados/sugestoes.json');
}

function lerSugestoes(?string $caminho = null): array
{
    $arquivo = caminhoSugestoes($caminho);
    if (!is_file($arquivo)) {
        return [];
    }

    $conteudo = file_get_contents($arquivo);
    if ($conteudo === false) {
        throw new RuntimeException('Não foi possível ler o arquivo de sugestões.');
    }

    $dados = json_decode($conteudo, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($dados)) {
        throw new RuntimeException('Formato inválido no arquivo de sugestões.');
    }

    return $dados;
}

function gravarSugestoes(array $lista, ?string $caminho = null): void
{
    $arquivo = caminhoSugestoes($caminho);
    $pasta = dirname($arquivo);

    if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar o diretório de dados.');
    }

    $json = json_encode(
        array_values($lista),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

    $temporario = $arquivo . '.tmp.' . bin2hex(random_bytes(6));
    $gravados = file_put_contents($temporario, $json . PHP_EOL, LOCK_EX);

    if ($gravados === false) {
        @unlink($temporario);
        throw new RuntimeException('Falha ao gravar arquivo temporário de sugestões.');
    }

    if (!rename($temporario, $arquivo)) {
        @unlink($temporario);
        throw new RuntimeException('Falha ao substituir o arquivo de sugestões.');
    }
}

function criarSugestao(array $dados, ?string $caminho = null): int
{
    $arquivo = caminhoSugestoes($caminho);
    $pasta = dirname($arquivo);

    if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possivel criar o diretório de dados.');
    }

    $caminhoTrava = $arquivo . '.lock';
    $trava = fopen($caminhoTrava, 'c+');
    if ($trava === false) {
        throw new RuntimeException('Não foi possivel acessar o arquivo de bloqueio.');
    }
    
    if (!flock($trava, LOCK_EX)){
        fclose($trava);
        throw new RuntimeException('Não foi possível obter o bloqueio para gravar a sugestão.');
    }

    try {
        $lista = lerSugestoes($arquivo);

        $maiorId = 0;
        foreach ($lista as $item) {
            if (is_array($item) && isset($item['id']) && is_int($item['id']) && $item['id'] > $maiorId) {
                $maiorId = $item['id'];
            }
        }

        $novoId = $maiorId + 1;
        $nome = is_string($dados['nome'] ?? null) && $dados['nome'] !== ''
            ? $dados['nome']
            : 'Anônimo';
        $categoria = is_string($dados['categoria'] ?? null) ? $dados['categoria'] : '';
        $mensagem = is_string($dados['mensagem'] ?? null) ? $dados['mensagem'] : '';

        $lista[] = [
            'id' => $novoId,
            'nome' => $nome,
            'categoria' => $categoria,
            'mensagem' => $mensagem,
            'criada_em' => date('c'),
        ];

        gravarSugestoes($lista, $arquivo);

        return $novoId;
    } finally {
        flock($trava, LOCK_UN);
        fclose($trava);
    }
}

function maisRecentesPrimeiro(array $lista): array
{
    $copia = array_values($lista);

    usort($copia, static function (mixed $a, mixed $b): int {
        $idA = is_array($a) && isset($a['id']) && is_int($a['id']) ? $a['id'] : 0;
        $idB = is_array($b) && isset($b['id']) && is_int($b['id']) ? $b['id'] : 0;

        return $idB <=> $idA;
    });

    return $copia;
}
 
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    set_exception_handler(static function (Throwable $e): void {
        error_log($e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo 'Ocorreu um erro interno ao processar a solicitação.';
        exit;
    });

    $valores = [
        'nome' => '',
        'categoria' => '',
        'mensagem' => '',
    ];
    $erros = [];
    $aviso = null;

    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($metodo === 'POST') {
        $resultado = validarSugestao($_POST);

        if ($resultado['erros'] === []) {
            criarSugestao($resultado['valores']);
            header('Location: sugestoes.php?msg=criada', true, 303);
            exit;
        }

        $valores = $resultado['valores'];
        $erros = $resultado['erros'];
    } elseif ($metodo === 'GET') {
        $aviso = textoDaMensagem($_GET['msg'] ?? null);
    } else {
        http_response_code(405);
        header('Allow: GET, POST');
        exit;
    }

    $sugestoes = maisRecentesPrimeiro(lerSugestoes());
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mural de Sugestões</title>
</head>
<body>
    <h1>Mural de Sugestões</h1>

    <?php if ($aviso !== null): ?>
        <p role="status"><?= e($aviso) ?></p>
    <?php endif; ?>

    <form method="post">
        <div>
            <label for="nome">Nome (opcional)</label><br>
            <input
                type="text"
                id="nome"
                name="nome"
                value="<?= e($valores['nome']) ?>"
                <?= isset($erros['nome']) ? 'aria-invalid="true" aria-describedby="erro-nome"' : '' ?>
            >
            <?php if (isset($erros['nome'])): ?>
                <p id="erro-nome"><?= e($erros['nome']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="categoria">Categoria</label><br>
            <select
                id="categoria"
                name="categoria"
                <?= isset($erros['categoria']) ? 'aria-invalid="true" aria-describedby="erro-categoria"' : '' ?>
            >
                <option value="">Selecione...</option>
                <option value="infra" <?= $valores['categoria'] === 'infra' ? 'selected' : '' ?>>Infraestrutura</option>
                <option value="ensino" <?= $valores['categoria'] === 'ensino' ? 'selected' : '' ?>>Ensino</option>
                <option value="eventos" <?= $valores['categoria'] === 'eventos' ? 'selected' : '' ?>>Eventos</option>
            </select>
            <?php if (isset($erros['categoria'])): ?>
                <p id="erro-categoria"><?= e($erros['categoria']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="mensagem">Sugestão</label><br>
            <textarea
                id="mensagem"
                name="mensagem"
                rows="4"
                cols="40"
                <?= isset($erros['mensagem']) ? 'aria-invalid="true" aria-describedby="erro-mensagem"' : '' ?>
            ><?= e($valores['mensagem']) ?></textarea>
            <?php if (isset($erros['mensagem'])): ?>
                <p id="erro-mensagem"><?= e($erros['mensagem']) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit">Enviar sugestão</button>
    </form>

    <hr>

    <h2>Sugestões enviadas</h2>

    <?php if ($sugestoes === []): ?>
        <p>Nenhuma sugestão enviada ainda.</p>
    <?php else: ?>
        <?php foreach ($sugestoes as $item): ?>
            <article>
                <p>
                    <strong><?= e($item['nome']) ?></strong>
                    (<?= e($item['categoria']) ?>) —
                    <small><?= e($item['criada_em'] ?? $item['data'] ?? '') ?></small>
                </p>
                <p><?= nl2br(e($item['mensagem'])) ?></p>
            </article>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
<?php
}