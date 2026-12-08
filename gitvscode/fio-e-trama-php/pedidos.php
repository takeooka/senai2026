<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();

$stmt = $pdo->prepare('
    SELECT p.*, (SELECT SUM(quantidade) FROM pedido_itens WHERE pedido_id = p.id) AS qtd_itens
    FROM pedidos p
    WHERE p.usuario_id = ?
    ORDER BY p.criado_em DESC, p.id DESC
');
$stmt->execute([$_SESSION['usuario_id']]);
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lateralRotulo = 'Pedidos';
$lateralTitulo = 'Suas compras.';
$lateralTexto  = 'Acompanhe tudo o que você já pediu.';
include 'includes/header.php';
?>
<main class="pagina">
  <h1>Meus pedidos</h1>

  <?php if (count($pedidos) === 0): ?>
    <p class="vazio">Você ainda não fez nenhum pedido. <a href="index.php#catalogo">Ver catálogo</a></p>
  <?php endif; ?>

  <?php foreach ($pedidos as $p): ?>
    <a class="pedido-linha" href="pedido.php?id=<?= (int)$p['id'] ?>">
      <div>
        <strong>Pedido #<?= (int)$p['id'] ?></strong>
        <span class="item-meta"><?= date('d/m/Y H:i', strtotime($p['criado_em'])) ?> · <?= (int)$p['qtd_itens'] ?> peça(s)</span>
      </div>
      <span class="selo"><?= h($p['status']) ?></span>
      <strong><?= dinheiro($p['total']) ?></strong>
    </a>
  <?php endforeach; ?>
</main>
<?php include 'includes/footer.php'; ?>
