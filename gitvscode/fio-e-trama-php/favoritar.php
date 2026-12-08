<?php
require 'conexao.php';
exigeLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = $_SESSION['usuario_id'];
    $pid = (int)($_POST['produto_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT 1 FROM favoritos WHERE usuario_id = ? AND produto_id = ?');
    $stmt->execute([$uid, $pid]);

    if ($stmt->fetch()) {
        // já era favorito: remove
        $pdo->prepare('DELETE FROM favoritos WHERE usuario_id = ? AND produto_id = ?')->execute([$uid, $pid]);
    } else {
        // não era favorito: adiciona (só se o produto existir)
        $pdo->prepare('INSERT INTO favoritos (usuario_id, produto_id) SELECT ?, id FROM produtos WHERE id = ?')->execute([$uid, $pid]);
    }
}

// volta para a página de onde veio (só páginas do próprio site)
$voltar = $_POST['voltar'] ?? 'index.php';
if (!preg_match('/^(index|favoritos)\.php(\?categoria=[^&#\s]*)?(#catalogo)?$/', $voltar)) {
    $voltar = 'index.php';
}
header('Location: ' . $voltar);
exit;
