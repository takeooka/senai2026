<?php
require 'conexao.php';

if (logado()) { header('Location: index.php'); exit; }

$erro = '';
$nome = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senha = $_POST['senha'] ?? '';
    $confirma = $_POST['confirma'] ?? '';

    if ($nome === '' || $email === '' || $senha === '') {
        $erro = 'Preencha todos os campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Digite um e-mail válido.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha precisa ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirma) {
        $erro = 'As senhas não são iguais.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erro = 'Este e-mail já tem cadastro. Entre na sua conta.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)');
            $stmt->execute([$nome, $email, $hash]);

            $_SESSION['usuario_id'] = $pdo->lastInsertId();
            $_SESSION['usuario_nome'] = $nome;
            header('Location: index.php');
            exit;
        }
    }
}

$lateralRotulo = 'Cadastro';
$lateralTitulo = 'Faça parte.';
$lateralTexto  = 'Salve suas peças favoritas, ganhe 10% de desconto e tenha sua conta em qualquer lugar.';
include 'includes/header.php';
?>
<main class="pagina-form">
  <div class="form-bloco">
    <h1>Criar conta</h1>
    <?php if (isset($_GET['aviso'])): ?>
      <p class="aviso">Cadastre-se para salvar peças na sua lista.</p>
    <?php endif; ?>

    <form method="post">
      <label for="nome">Nome</label>
      <input id="nome" type="text" name="nome" value="<?= h($nome) ?>" required>

      <label for="email">E-mail</label>
      <input id="email" type="email" name="email" value="<?= h($email) ?>" required>

      <label for="senha">Senha (mínimo 6 caracteres)</label>
      <input id="senha" type="password" name="senha" required>

      <label for="confirma">Repita a senha</label>
      <input id="confirma" type="password" name="confirma" required>

      <?php if ($erro): ?><p class="erro"><?= h($erro) ?></p><?php endif; ?>

      <button class="botao" type="submit">Criar conta</button>
    </form>

    <p class="troca">Já tem conta? <a href="login.php">Entrar</a></p>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
