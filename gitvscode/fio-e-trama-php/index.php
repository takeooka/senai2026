<?php
require 'conexao.php';
require 'includes/funcoes.php';

$categoria = $_GET['categoria'] ?? 'Todos';
$categorias = $pdo->query('SELECT DISTINCT categoria FROM produtos ORDER BY categoria')->fetchAll(PDO::FETCH_COLUMN);

if ($categoria === 'Todos') {
    $produtos = $pdo->query('SELECT * FROM produtos')->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare('SELECT * FROM produtos WHERE categoria = ?');
    $stmt->execute([$categoria]);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$favoritos = [];
if (logado()) {
    $stmt = $pdo->prepare('SELECT produto_id FROM favoritos WHERE usuario_id = ?');
    $stmt->execute([$_SESSION['usuario_id']]);
    $favoritos = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Foto de capa: coloque a imagem em img/hero.jpg (também aceita png, jpeg e webp)
$hero = null;
foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
    if (file_exists(__DIR__ . "/img/hero.$ext")) { $hero = "img/hero.$ext"; break; }
}

$cupomUsuario = cupomDisponivel($pdo);   // cupom ainda não usado (ou null)

$classeConteudo = 'com-hero';   // deixa o menu por cima da foto
$lateralRotulo = 'Coleção 2026';
$lateralTitulo = 'Além da moda.';
$lateralTexto  = 'Uma casa de moda que une design, ousadia e tecnologia.';
include 'includes/header.php';
?>
<main>

  <section class="hero <?= $hero ? '' : 'hero-sem-foto' ?>">
    <?php if ($hero): ?>
      <img class="hero-foto" src="<?= h($hero) ?>" alt="">
    <?php endif; ?>
    <div class="hero-veu"></div>

    <div class="hero-titulo">
      <h1><?= h(mb_strtoupper($nomeSite)) ?></h1>
      <a class="faixa" href="#catalogo">Ver peças</a>
    </div>

    <p class="hero-assinatura">Coleção Outono Inverno</p>
  </section>

  <?php if (!logado()): ?>
  <section class="vantagens">
    <h2>O que você consegue fazer ao se cadastrar?</h2>
    <div class="vantagens-grade">
      <div>
        <h3>Montar sua lista</h3>
        <p>Salve as peças que você gostou e acesse a sua lista de qualquer lugar.</p>
      </div>
      <div>
        <h3>Ganhar 10% de desconto</h3>
        <p>Todo novo cadastro recebe um cupom válido na primeira compra.</p>
      </div>
      <div>
        <h3>Ter sua conta</h3>
        <p>Entre com e-mail e senha e continue de onde parou.</p>
      </div>
      <div>
        <h3>Comprar com facilidade</h3>
        <p>Use o carrinho, finalize no checkout e acompanhe todos os seus pedidos.</p>
      </div>
    </div>
    <a class="botao" href="cadastro.php">Criar minha conta</a>
  </section>
  <?php elseif ($cupomUsuario): ?>
  <section class="vantagens vantagens-logado">
    <p>Seu cupom de boas-vindas: <strong><?= h($cupomUsuario['codigo']) ?></strong> &nbsp;&middot;&nbsp; <?= (int)$cupomUsuario['percentual'] ?>% na primeira compra, aplicado automaticamente no checkout</p>
  </section>
  <?php endif; ?>

  <section class="catalogo" id="catalogo">
    <div class="catalogo-topo">
      <h2>Catálogo</h2>
      <div class="filtros">
        <a href="index.php#catalogo" class="<?= $categoria === 'Todos' ? 'ativo' : '' ?>">Todos</a>
        <?php foreach ($categorias as $c): ?>
          <a href="index.php?categoria=<?= urlencode($c) ?>#catalogo" class="<?= $categoria === $c ? 'ativo' : '' ?>"><?= h($c) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="grade">
      <?php foreach ($produtos as $p):
          $favorito = in_array($p['id'], $favoritos);
          $voltar = 'index.php' . ($categoria !== 'Todos' ? '?categoria=' . urlencode($categoria) : '') . '#catalogo';
          include 'includes/card.php';
      endforeach; ?>
    </div>
  </section>

</main>
<?php include 'includes/footer.php'; ?>
