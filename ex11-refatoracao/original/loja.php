<?php
// loja.php - tudo em um arquivo só. Funciona, mas é difícil de manter e inseguro.
$nomeSite = 'Loja Lyon';
$produtos = [
    ['nome' => 'Cidre',               'preco' => 18.9],
    ['nome' => 'Jus de <b>pomme</b>', 'preco' => 12.5],
    ['nome' => 'Confiture "maison"',  'preco' => 14.0],
];

function preco($v) {
    return 'R$ ' . number_format($v, 2, ',', '.');
}

$pagina = $_GET['p'] ?? 'inicio';
$lang   = $_GET['lang'] ?? 'pt';
$nome   = $_GET['nome'] ?? 'visitante';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="UTF-8">
  <title><?= $nomeSite ?></title>
</head>
<body>
<nav>
  <a href="loja.php?p=inicio&lang=<?= $lang ?>">Início</a>
  <a href="loja.php?p=produtos&lang=<?= $lang ?>">Produtos</a>
  <a href="loja.php?p=contato&lang=<?= $lang ?>">Contato</a>
</nav>
<?php if ($pagina == 'inicio'): ?>
  <h1>Olá, <?= $nome ?>!</h1>
  <p>Bem-vindo à <?= $nomeSite ?>.</p>
<?php elseif ($pagina == 'produtos'): ?>
  <h1>Produtos</h1>
  <ul>
  <?php foreach ($produtos as $p): ?>
    <li title="<?= $p['nome'] ?>"><?= $p['nome'] ?> - <?= preco($p['preco']) ?></li>
  <?php endforeach; ?>
  </ul>
<?php elseif ($pagina == 'contato'): ?>
  <h1>Contato</h1>
  <form method="post" action="loja.php?p=contato&lang=<?= $lang ?>">
    <input type="text" name="msg" placeholder="Sua mensagem">
    <button>Enviar</button>
  </form>
  <?php if (isset($_POST['msg'])): ?>
    <p>Você disse: <?= $_POST['msg'] ?></p>
  <?php endif; ?>
<?php else: ?>
  <h1>Página não encontrada</h1>
<?php endif; ?>
<footer><?= $nomeSite ?> - <?= date('Y') ?></footer>
</body>
</html>
