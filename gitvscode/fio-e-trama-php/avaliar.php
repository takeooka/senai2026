<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$uid  = $_SESSION['usuario_id'];
$pid  = (int)($_POST['produto_id'] ?? 0);
$acao = $_POST['acao'] ?? 'salvar';

// o produto precisa existir
$s = $pdo->prepare('SELECT 1 FROM produtos WHERE id = ?');
$s->execute([$pid]);
if (!$s->fetchColumn()) { header('Location: index.php'); exit; }

if ($acao === 'excluir') {
    // só apaga a avaliação do próprio usuário logado
    $pdo->prepare('DELETE FROM avaliacoes WHERE usuario_id = ? AND produto_id = ?')->execute([$uid, $pid]);
    $_SESSION['aval_msg'] = ['ok', 'Sua avaliação foi excluída.'];
} else {
    $nota = (int)($_POST['nota'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? '');
    $comentario = mb_substr($comentario, 0, 500);

    if ($nota < 1 || $nota > 5) {
        $_SESSION['aval_msg'] = ['erro', 'Escolha uma nota de 1 a 5 estrelas.'];
    } else {
        // 1 avaliação por usuário e produto: se já existir, atualiza
        $pdo->prepare('
            INSERT INTO avaliacoes (usuario_id, produto_id, nota, comentario)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE nota = VALUES(nota), comentario = VALUES(comentario), avaliado_em = NOW()
        ')->execute([$uid, $pid, $nota, $comentario !== '' ? $comentario : null]);
        $_SESSION['aval_msg'] = ['ok', 'Avaliação publicada. Obrigado!'];
    }
}

header('Location: produto.php?id=' . $pid . '#avaliacoes');
exit;
