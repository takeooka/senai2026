<?php
// Espera: $p (produto), $favorito (bool), $voltar (página de retorno)
$img = null;
foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
    if (file_exists(__DIR__ . "/../img/produtos/{$p['id']}.$ext")) { $img = "img/produtos/{$p['id']}.$ext"; break; }
}
?>
<article class="peca">
  <div class="peca-foto">
    <?php if ($img): ?>
      <img src="<?= h($img) ?>" alt="<?= h($p['nome']) ?>">
    <?php else: ?>
      <span class="peca-emoji"><?= h($p['emoji']) ?></span>
    <?php endif; ?>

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
  <h3><?= h($p['nome']) ?></h3>
  <div class="peca-info">
    <span><?= h($p['categoria']) ?></span>
    <strong>R$ <?= number_format($p['preco'], 2, ',', '.') ?></strong>
  </div>
</article>
