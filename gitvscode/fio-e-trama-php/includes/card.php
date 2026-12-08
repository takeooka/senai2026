<?php
// Espera: $p (produto), $favorito (bool), $voltar (página de retorno)
$resumo = resumoAvaliacoes($pdo)[$p['id']] ?? null;
?>
<article class="peca">
  <div class="peca-foto">
    <a class="peca-link" href="produto.php?id=<?= (int)$p['id'] ?>" aria-label="Ver <?= h($p['nome']) ?>"><?= fotoProduto($p) ?></a>

    <?php if (logado()): ?>
      <form method="post" action="favoritar.php">
        <input type="hidden" name="produto_id" value="<?= (int)$p['id'] ?>">
        <input type="hidden" name="voltar" value="<?= h($voltar) ?>">
        <button class="coracao <?= $favorito ? 'ativo' : '' ?>" title="<?= $favorito ? 'Remover da lista' : 'Salvar na lista' ?>">
          <?= $favorito ? '♥' : '♡' ?>
        </button>
      </form>
    <?php else: ?>
      <a class="coracao" href="cadastro.php?aviso=1" title="Cadastre-se para salvar na sua lista">♡</a>
    <?php endif; ?>
  </div>
  <h3><a href="produto.php?id=<?= (int)$p['id'] ?>"><?= h($p['nome']) ?></a></h3>
  <div class="peca-info">
    <span><?= h($p['categoria']) ?></span>
    <strong><?= dinheiro($p['preco']) ?></strong>
  </div>
  <?php if ($resumo): ?>
    <div class="peca-nota">
      <span class="estrelas"><?= estrelas($resumo['media']) ?></span>
      <small><?= number_format($resumo['media'], 1, ',', '') ?> (<?= (int)$resumo['total'] ?>)</small>
    </div>
  <?php endif; ?>
</article>
