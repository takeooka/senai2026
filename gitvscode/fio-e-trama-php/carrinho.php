<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();

$itens = itensCarrinho($pdo);
$subtotal = subtotalDe($itens);
$frete = freteDe($subtotal);
$total = $subtotal + $frete;
$msg = mensagem();

$lateralRotulo = 'Carrinho';
$lateralTitulo = 'Sua seleção.';
$lateralTexto  = 'Confira as peças, ajuste as quantidades e siga para o checkout.';
include 'includes/header.php';
?>
<main class="pagina">
  <h1>Carrinho</h1>
  <?php if ($msg): ?><div class="caixa-ok"><?= h($msg) ?></div><?php endif; ?>

  <?php if (count($itens) === 0): ?>
    <p class="vazio">Seu carrinho está vazio. <a href="index.php#catalogo">Ver catálogo</a></p>
  <?php else: ?>
  <div class="carrinho-grade">
    <section>
      <?php foreach ($itens as $n => $it): ?>
      <div class="item">
        <a class="item-foto" href="produto.php?id=<?= (int)$it['id'] ?>"><?= fotoProduto($it) ?></a>

        <div class="item-dados">
          <h3><a href="produto.php?id=<?= (int)$it['id'] ?>"><?= h($it['nome']) ?></a></h3>
          <p class="item-meta">Tamanho <?= h($it['tamanho']) ?> · <?= dinheiro($it['preco']) ?> cada</p>

          <form method="post" action="carrinho_acao.php" class="item-qtd">
            <input type="hidden" name="acao" value="atualizar">
            <input type="hidden" name="produto_id" value="<?= (int)$it['id'] ?>">
            <input type="hidden" name="tamanho" value="<?= h($it['tamanho']) ?>">
            <label class="so-leitor" for="q<?= $n ?>">Quantidade</label>
            <select class="seletor" id="q<?= $n ?>" name="quantidade" onchange="this.form.submit()">
              <?php for ($q = 1; $q <= 10; $q++): ?>
                <option value="<?= $q ?>" <?= $q == $it['quantidade'] ? 'selected' : '' ?>><?= $q ?></option>
              <?php endfor; ?>
            </select>
            <noscript><button class="link-acao">Atualizar</button></noscript>
          </form>

          <form method="post" action="carrinho_acao.php">
            <input type="hidden" name="acao" value="remover">
            <input type="hidden" name="produto_id" value="<?= (int)$it['id'] ?>">
            <input type="hidden" name="tamanho" value="<?= h($it['tamanho']) ?>">
            <button class="link-acao">Remover</button>
          </form>
        </div>

        <div class="item-total"><?= dinheiro($it['preco'] * $it['quantidade']) ?></div>
      </div>
      <?php endforeach; ?>
    </section>

    <aside class="resumo">
      <h2>Resumo</h2>
      <div class="linha"><span>Subtotal</span><span><?= dinheiro($subtotal) ?></span></div>
      <div class="linha"><span>Frete</span><span><?= $frete > 0 ? dinheiro($frete) : 'Grátis' ?></span></div>
      <div class="linha total"><span>Total</span><span><?= dinheiro($total) ?></span></div>
      <?php if ($frete > 0): ?>
        <p class="dica">Faltam <?= dinheiro(FRETE_GRATIS_ACIMA - $subtotal) ?> para o frete grátis.</p>
      <?php endif; ?>
      <?php if (cupomDisponivel($pdo)): ?><p class="dica">Seu cupom de boas-vindas será aplicado no checkout.</p><?php endif; ?>
      <a class="botao" href="checkout.php">Finalizar compra</a>
      <a class="link-continuar" href="index.php#catalogo">Continuar comprando</a>
    </aside>
  </div>
  <?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?>
