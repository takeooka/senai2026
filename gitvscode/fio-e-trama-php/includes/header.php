<?php
require_once __DIR__ . '/funcoes.php';

// Variáveis opcionais definidas em cada página, antes do include:
$lateralRotulo = $lateralRotulo ?? 'Coleção 2026';
$lateralTitulo = $lateralTitulo ?? 'Além da moda.';
$lateralTexto  = $lateralTexto  ?? 'Uma casa de moda que une design, ousadia e tecnologia.';
$qtdNoCarrinho = qtdCarrinho($pdo);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($nomeSite) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Bodoni+Moda:opsz,wght@6..96,400;6..96,600;6..96,800&family=Italiana&family=Montserrat:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="carrinho.css">
</head>
<body>
<div class="layout">

  <aside class="lateral">
    <div class="lateral-topo">
      <span class="rotulo"><?= h($lateralRotulo) ?></span>
      <span class="linha-ouro"></span>
      <h2><?= h($lateralTitulo) ?></h2>
      <p><?= h($lateralTexto) ?></p>
    </div>
    <small class="lateral-rodape">Loja conceito · Projeto Senai · 2026</small>
  </aside>

  <div class="conteudo <?= $classeConteudo ?? '' ?>">
    <nav class="topo">
      <a href="index.php#catalogo">Catálogo</a>
      <?php if (logado()): ?>
        <a href="favoritos.php">Minha lista</a>
        <a href="pedidos.php">Pedidos</a>
        <a href="carrinho.php">Carrinho<?php if ($qtdNoCarrinho > 0): ?><span class="contador"><?= $qtdNoCarrinho ?></span><?php endif; ?></a>
        <a href="perfil.php" class="ola">Olá, <?= h(explode(' ', $_SESSION['usuario_nome'])[0]) ?></a>
        <a href="logout.php">Sair</a>
      <?php else: ?>
        <a href="login.php">Entrar</a>
        <a href="cadastro.php" class="destaque">Cadastre-se</a>
      <?php endif; ?>
      <a href="index.php" class="icone-home" aria-label="Início">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5 1.5 11.5h3V21h5.5v-6h4v6h5.5v-9.5h3z"/></svg>
      </a>
    </nav>
