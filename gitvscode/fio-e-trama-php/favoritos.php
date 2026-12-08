<?php
require 'conexao.php';
exigeLogin();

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
      <p class="cupom-linha">Cupom: <strong>BEMVINDO10</strong> &middot; 10% na primeira compra</p>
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
