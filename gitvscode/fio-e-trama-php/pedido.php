<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM pedidos WHERE id = ? AND usuario_id = ?');
$stmt->execute([$id, $_SESSION['usuario_id']]);
$pedido = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pedido) { header('Location: pedidos.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM pedido_itens WHERE pedido_id = ?');
$stmt->execute([$id]);
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

$novo = isset($_GET['novo']);

$lateralRotulo = 'Pedido #' . $pedido['id'];
$lateralTitulo = $novo ? 'Obrigado pela compra.' : 'Detalhes do pedido.';
$lateralTexto  = 'Guardamos o histórico de todos os seus pedidos.';
include 'includes/header.php';
?>
<main class="pagina">
  <?php if ($novo): ?>
    <div class="caixa-ok">Compra realizada com sucesso! Seu pedido foi registrado.</div>
  <?php endif; ?>

  <h1>Pedido #<?= (int)$pedido['id'] ?></h1>
  <p><span class="selo"><?= h($pedido['status']) ?></span>
     <span class="item-meta">&nbsp; Feito em <?= date('d/m/Y H:i', strtotime($pedido['criado_em'])) ?></span></p>

  <div class="carrinho-grade" style="margin-top:36px">
    <section>
      <h2>Itens</h2>
      <?php foreach ($itens as $it): ?>
        <div class="linha item-pedido">
          <span><?= (int)$it['quantidade'] ?>x <?= h($it['nome_produto']) ?> <small>(tamanho <?= h($it['tamanho']) ?>)</small></span>
          <span><?= dinheiro($it['preco_unitario'] * $it['quantidade']) ?></span>
        </div>
      <?php endforeach; ?>

      <h2 style="margin-top:40px">Entrega</h2>
      <p class="texto-endereco">
        <?= h($pedido['rua']) ?>, <?= h($pedido['numero']) ?><?= $pedido['complemento'] ? ' - ' . h($pedido['complemento']) : '' ?><br>
        <?= h($pedido['bairro']) ?> · <?= h($pedido['cidade']) ?>/<?= h($pedido['estado']) ?><br>
        CEP <?= h(substr($pedido['cep'], 0, 5) . '-' . substr($pedido['cep'], 5)) ?>
      </p>
    </section>

    <aside class="resumo">
      <h2>Resumo</h2>
      <div class="linha"><span>Subtotal</span><span><?= dinheiro($pedido['subtotal']) ?></span></div>
      <?php if ($pedido['desconto'] > 0): ?>
        <div class="linha desconto"><span>Desconto (<?= h($pedido['cupom']) ?>)</span><span>- <?= dinheiro($pedido['desconto']) ?></span></div>
      <?php endif; ?>
      <div class="linha"><span>Frete</span><span><?= $pedido['frete'] > 0 ? dinheiro($pedido['frete']) : 'Grátis' ?></span></div>
      <div class="linha total"><span>Total</span><span><?= dinheiro($pedido['total']) ?></span></div>
      <p class="dica">Pagamento: <?= h(nomePagamento($pedido['forma_pagamento'])) ?> (simulado)</p>
      <a class="botao" href="index.php#catalogo">Continuar comprando</a>
      <a class="link-continuar" href="pedidos.php">Ver todos os pedidos</a>
    </aside>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
