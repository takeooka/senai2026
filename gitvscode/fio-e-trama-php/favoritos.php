<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();

$cupomUsuario = cupomDisponivel($pdo);

$stmt = $pdo->prepare('
    SELECT p.* FROM produtos p
    JOIN favoritos f ON f.produto_id = p.id
    WHERE f.usuario_id = ?
');
$stmt->execute([$_SESSION['usuario_id']]);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lateralRotulo = 'Minha lista';
$lateralTitulo = 'Suas escolhas.';
$lateralTexto  = 'As peças que você salvou ficam guardadas aqui.';
include 'includes/header.php';
?>
<main>
  <section class="catalogo">
    <div class="catalogo-topo">
      <h2>Minha lista</h2>
      <?php if ($cupomUsuario): ?><p class="cupom-linha">Cupom disponível: <strong><?= h($cupomUsuario['codigo']) ?></strong> &middot; <?= (int)$cupomUsuario['percentual'] ?>% na primeira compra</p><?php endif; ?>
    </div>

    <?php if (count($produtos) === 0): ?>
      <p class="vazio">Sua lista está vazia. Toque no ♡ de uma peça para salvar. <a href="index.php#catalogo">Ver catálogo</a></p>
    <?php endif; ?>

    <div class="grade">
      <?php foreach ($produtos as $p):
          $favorito = true;
          $voltar = 'favoritos.php';
          include 'includes/card.php';
      endforeach; ?>
    </div>
  </section>
</main>
<?php include 'includes/footer.php'; ?>
