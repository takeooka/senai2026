<?php
require 'conexao.php';
require 'includes/funcoes.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM produtos WHERE id = ?');
$stmt->execute([$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) { header('Location: index.php'); exit; }

$tamanhos = tamanhosDe($p['categoria']);
$erroMsg = mensagem();

// ----- avaliações (públicas: qualquer visitante lê; só logado escreve) -----
$stmt = $pdo->prepare('
    SELECT a.*, u.nome
    FROM avaliacoes a
    JOIN usuarios u ON u.id = a.usuario_id
    WHERE a.produto_id = ?
    ORDER BY a.avaliado_em DESC
');
$stmt->execute([$id]);
$avaliacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalAval = count($avaliacoes);
$mediaAval = $totalAval ? array_sum(array_column($avaliacoes, 'nota')) / $totalAval : 0;

$minha = null;
if (logado()) {
    foreach ($avaliacoes as $a) {
        if ($a['usuario_id'] == $_SESSION['usuario_id']) $minha = $a;
    }
}
$msgAval = $_SESSION['aval_msg'] ?? null;
unset($_SESSION['aval_msg']);

$lateralRotulo = $p['categoria'];
$lateralTitulo = 'Escolha o seu tamanho.';
$lateralTexto  = 'Peça da coleção Outono Inverno.';
include 'includes/header.php';
?>
<main>
  <div class="produto">
    <div class="produto-foto"><?= fotoProduto($p) ?></div>

    <div class="produto-info">
      <p class="migalha"><a href="index.php#catalogo">Catálogo</a> / <?= h($p['categoria']) ?></p>
      <span class="produto-cat"><?= h($p['categoria']) ?></span>
      <h1><?= h($p['nome']) ?></h1>
      <div class="produto-preco"><?= dinheiro($p['preco']) ?></div>
      <p class="produto-detalhe">Até 3x sem juros no cartão</p>

      <?php if ($erroMsg): ?><p class="erro"><?= h($erroMsg) ?></p><?php endif; ?>

      <?php if (logado()): ?>
      <form method="post" action="carrinho_acao.php">
        <input type="hidden" name="produto_id" value="<?= (int)$p['id'] ?>">

        <p class="opcao-titulo">Tamanho</p>
        <div class="tamanhos">
          <?php foreach ($tamanhos as $t): ?>
            <label class="tamanho">
              <input type="radio" name="tamanho" value="<?= h($t) ?>" <?= count($tamanhos) === 1 ? 'checked' : '' ?> required>
              <span><?= h($t) ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <p class="opcao-titulo">Quantidade</p>
        <select class="seletor" name="quantidade">
          <?php for ($q = 1; $q <= 10; $q++): ?><option value="<?= $q ?>"><?= $q ?></option><?php endfor; ?>
        </select>

        <div class="acoes-produto">
          <button class="botao" type="submit" name="acao" value="adicionar">Adicionar ao carrinho</button>
          <button class="botao claro" type="submit" name="acao" value="comprar">Comprar agora</button>
        </div>
      </form>
      <?php else: ?>
        <div class="aviso" style="margin-top:28px">Entre na sua conta para comprar. É rápido e você ganha 10% na primeira compra.</div>
        <div class="acoes-produto">
          <a class="botao" href="login.php">Entrar</a>
          <a class="botao claro" href="cadastro.php">Criar conta</a>
        </div>
      <?php endif; ?>

      <ul class="produto-beneficios">
        <li>Frete grátis em compras acima de <?= dinheiro(FRETE_GRATIS_ACIMA) ?></li>
        <li>10% de desconto na primeira compra com o cupom <?= CUPOM_BOAS_VINDAS ?></li>
      </ul>
    </div>
  </div>

  <section class="avaliacoes" id="avaliacoes">
    <div class="avaliacoes-topo">
      <h2>Avaliações</h2>
      <?php if ($totalAval): ?>
        <div class="media">
          <strong><?= number_format($mediaAval, 1, ',', '') ?></strong>
          <span class="estrelas"><?= estrelas($mediaAval) ?></span>
          <small><?= $totalAval ?> <?= $totalAval === 1 ? 'avaliação' : 'avaliações' ?></small>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($msgAval): ?>
      <div class="<?= $msgAval[0] === 'ok' ? 'caixa-ok' : 'caixa-erro' ?>"><?= h($msgAval[1]) ?></div>
    <?php endif; ?>

    <div class="avaliacoes-grade">
      <div>
        <?php if ($totalAval === 0): ?>
          <p class="vazio">Esta peça ainda não tem avaliações. Seja a primeira pessoa a avaliar.</p>
        <?php endif; ?>

        <?php foreach ($avaliacoes as $a): ?>
          <article class="avaliacao">
            <div class="avaliacao-cab">
              <span class="estrelas"><?= estrelas($a['nota']) ?></span>
              <strong><?= h(nomeCurto($a['nome'])) ?></strong>
              <?php if ($minha && $a['usuario_id'] == $minha['usuario_id']): ?><span class="minha-tag">Sua avaliação</span><?php endif; ?>
              <small class="item-meta"><?= date('d/m/Y', strtotime($a['avaliado_em'])) ?></small>
            </div>
            <?php if ($a['comentario']): ?><p><?= nl2br(h($a['comentario'])) ?></p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>

      <div>
        <?php if (logado()): ?>
          <form method="post" action="avaliar.php" class="form-aval">
            <input type="hidden" name="produto_id" value="<?= (int)$p['id'] ?>">
            <h3><?= $minha ? 'Editar minha avaliação' : 'Avaliar esta peça' ?></h3>

            <p class="opcao-titulo">Sua nota</p>
            <div class="nota-escolha">
              <?php for ($n = 5; $n >= 1; $n--): ?>
                <input type="radio" id="nota<?= $n ?>" name="nota" value="<?= $n ?>" <?= ($minha && $minha['nota'] == $n) ? 'checked' : '' ?> required>
                <label for="nota<?= $n ?>" title="<?= $n ?> de 5">★<span class="so-leitor"> <?= $n ?> de 5</span></label>
              <?php endfor; ?>
            </div>

            <p class="opcao-titulo">Comentário (opcional)</p>
            <textarea name="comentario" maxlength="500" placeholder="Conte como foi o caimento, o tecido, a qualidade..."><?= h($minha['comentario'] ?? '') ?></textarea>

            <div class="acoes-produto">
              <button class="botao" type="submit" name="acao" value="salvar"><?= $minha ? 'Atualizar avaliação' : 'Publicar avaliação' ?></button>
              <?php if ($minha): ?>
                <button class="link-acao" type="submit" name="acao" value="excluir" formnovalidate>Excluir minha avaliação</button>
              <?php endif; ?>
            </div>
          </form>
        <?php else: ?>
          <div class="form-aval">
            <h3>Avaliar esta peça</h3>
            <p class="dica">Entre na sua conta para dar uma nota e deixar um comentário.</p>
            <div class="acoes-produto">
              <a class="botao" href="login.php">Entrar</a>
              <a class="botao claro" href="cadastro.php">Criar conta</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php include 'includes/footer.php'; ?>
