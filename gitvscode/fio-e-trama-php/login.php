<?php
require 'conexao.php';

if (logado()) { header('Location: index.php'); exit; }

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($senha, $u['senha'])) {
        $_SESSION['usuario_id'] = $u['id'];
        $_SESSION['usuario_nome'] = $u['nome'];
        header('Location: index.php');
        exit;
    } else {
        $erro = 'E-mail ou senha incorretos.';
    }
}

$lateralRotulo = 'Acesso';
$lateralTitulo = 'Bem-vinda de volta.';
$lateralTexto  = 'Entre para ver a sua lista de peças e o seu cupom.';
include 'includes/header.php';
?>
<main class="pagina-form">
  <div class="form-bloco">
    <h1>Entrar</h1>

    <form method="post">
      <label for="email">E-mail</label>
      <input id="email" type="email" name="email" required>

      <label for="senha">Senha</label>
      <input id="senha" type="password" name="senha" required>

      <?php if ($erro): ?><p class="erro"><?= h($erro) ?></p><?php endif; ?>

      <button class="botao" type="submit">Entrar</button>
    </form>

    <p class="troca">Ainda não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
