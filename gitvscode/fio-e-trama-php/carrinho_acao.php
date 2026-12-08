<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: carrinho.php'); exit; }

$uid  = $_SESSION['usuario_id'];
$acao = $_POST['acao'] ?? '';
$pid  = (int)($_POST['produto_id'] ?? 0);
$tam  = trim($_POST['tamanho'] ?? '');

if ($acao === 'adicionar' || $acao === 'comprar') {
    $qtd = max(1, min(10, (int)($_POST['quantidade'] ?? 1)));

    // o produto precisa existir e o tamanho precisa ser válido para a categoria dele
    $s = $pdo->prepare('SELECT categoria FROM produtos WHERE id = ?');
    $s->execute([$pid]);
    $cat = $s->fetchColumn();

    if ($cat === false || !in_array($tam, tamanhosDe($cat), true)) {
        $_SESSION['msg'] = 'Escolha um tamanho para continuar.';
        header('Location: produto.php?id=' . $pid);
        exit;
    }

    // se já estiver no carrinho, soma a quantidade (máximo 10)
    $pdo->prepare('
        INSERT INTO carrinho (usuario_id, produto_id, tamanho, quantidade)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE quantidade = LEAST(quantidade + VALUES(quantidade), 10)
    ')->execute([$uid, $pid, $tam, $qtd]);

    $_SESSION['msg'] = 'Peça adicionada ao carrinho.';
    header('Location: ' . ($acao === 'comprar' ? 'checkout.php' : 'carrinho.php'));
    exit;
}

if ($acao === 'atualizar') {
    $qtd = (int)($_POST['quantidade'] ?? 1);
    if ($qtd <= 0) {
        $pdo->prepare('DELETE FROM carrinho WHERE usuario_id = ? AND produto_id = ? AND tamanho = ?')->execute([$uid, $pid, $tam]);
    } else {
        $qtd = min(10, $qtd);
        $pdo->prepare('UPDATE carrinho SET quantidade = ? WHERE usuario_id = ? AND produto_id = ? AND tamanho = ?')->execute([$qtd, $uid, $pid, $tam]);
    }
}

if ($acao === 'remover') {
    $pdo->prepare('DELETE FROM carrinho WHERE usuario_id = ? AND produto_id = ? AND tamanho = ?')->execute([$uid, $pid, $tam]);
    $_SESSION['msg'] = 'Peça removida do carrinho.';
}

header('Location: carrinho.php');
exit;
