<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();
$uid = $_SESSION['usuario_id'];

$stmt = $pdo->prepare('SELECT id, nome, email, criado_em FROM usuarios WHERE id = ?');
$stmt->execute([$uid]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$u) { session_destroy(); header('Location: login.php'); exit; }

$erroDados = '';
$erroSenha = '';
$acao = $_POST['acao'] ?? '';

// ----- editar nome e e-mail -----
if ($acao === 'dados') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $u['nome'] = $nome;     // mantém o que a pessoa digitou se der erro
    $u['email'] = $email;

    if ($nome === '' || $email === '') {
        $erroDados = 'Preencha nome e e-mail.';
    } elseif (mb_strlen($nome) > 100 || mb_strlen($email) > 150) {
        $erroDados = 'Nome ou e-mail muito longo.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erroDados = 'Digite um e-mail válido.';
    } else {
        $s = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? AND id <> ?');
        $s->execute([$email, $uid]);
        if ($s->fetch()) {
            $erroDados = 'Este e-mail já é de outra conta.';
        } else {
            $pdo->prepare('UPDATE usuarios SET nome = ?, email = ? WHERE id = ?')->execute([$nome, $email, $uid]);
            $_SESSION['usuario_nome'] = $nome;
            $_SESSION['msg'] = 'Seus dados foram atualizados.';
            header('Location: perfil.php');
            exit;
        }
    }
}

// ----- trocar senha (exige a senha atual) -----
if ($acao === 'senha') {
    $atual    = $_POST['senha_atual'] ?? '';
    $nova     = $_POST['senha_nova'] ?? '';
    $confirma = $_POST['senha_confirma'] ?? '';

    $s = $pdo->prepare('SELECT senha FROM usuarios WHERE id = ?');
    $s->execute([$uid]);
    $hashAtual = $s->fetchColumn();

    if (!password_verify($atual, $hashAtual)) {
        $erroSenha = 'A senha atual está incorreta.';
    } elseif (strlen($nova) < 6) {
        $erroSenha = 'A nova senha precisa ter pelo menos 6 caracteres.';
    } elseif ($nova !== $confirma) {
        $erroSenha = 'As senhas novas não são iguais.';
    } else {
        $pdo->prepare('UPDATE usuarios SET senha = ? WHERE id = ?')->execute([password_hash($nova, PASSWORD_DEFAULT), $uid]);
        $_SESSION['msg'] = 'Senha alterada com sucesso.';
        header('Location: perfil.php');
        exit;
    }
}

// ----- números da conta -----
$s = $pdo->prepare('SELECT COUNT(*) AS qtd, COALESCE(SUM(total), 0) AS gasto FROM pedidos WHERE usuario_id = ?');
$s->execute([$uid]);
$ped = $s->fetch(PDO::FETCH_ASSOC);

$s = $pdo->prepare('SELECT COUNT(*) FROM favoritos WHERE usuario_id = ?');
$s->execute([$uid]);
$qtdFavoritos = (int)$s->fetchColumn();

$s = $pdo->prepare('
    SELECT a.nota, a.comentario, a.avaliado_em, p.id, p.nome
    FROM avaliacoes a
    JOIN produtos p ON p.id = a.produto_id
    WHERE a.usuario_id = ?
    ORDER BY a.avaliado_em DESC
');
$s->execute([$uid]);
$minhasAvaliacoes = $s->fetchAll(PDO::FETCH_ASSOC);

$cupom = cupomDisponivel($pdo);
$msg = mensagem();

$lateralRotulo = 'Minha conta';
$lateralTitulo = 'Seus dados.';
$lateralTexto  = 'Atualize suas informações, troque a senha e veja o que você já fez na loja.';
include 'includes/header.php';
?>
<main class="pagina">
  <h1>Minha conta</h1>
  <p class="item-meta" style="margin:-14px 0 30px">Cliente desde <?= date('d/m/Y', strtotime($u['criado_em'])) ?></p>

  <?php if ($msg): ?><div class="caixa-ok"><?= h($msg) ?></div><?php endif; ?>

  <div class="perfil-resumo">
    <a class="dado" href="pedidos.php"><strong><?= (int)$ped['qtd'] ?></strong><span>Pedidos</span></a>
    <div class="dado"><strong><?= dinheiro($ped['gasto']) ?></strong><span>Total em compras</span></div>
    <a class="dado" href="favoritos.php"><strong><?= $qtdFavoritos ?></strong><span>Favoritos</span></a>
    <div class="dado"><strong><?= count($minhasAvaliacoes) ?></strong><span>Avaliações</span></div>
    <div class="dado"><strong><?= $cupom ? h($cupom['codigo']) : 'Nenhum' ?></strong><span><?= $cupom ? (int)$cupom['percentual'] . '% na primeira compra' : 'Cupom disponível' ?></span></div>
  </div>

  <div class="perfil-grade">
    <form method="post">
      <h2>Meus dados</h2>
      <div class="campo"><label for="nome">Nome</label><input id="nome" name="nome" maxlength="100" value="<?= h($u['nome']) ?>" required></div>
      <div class="campo"><label for="email">E-mail</label><input id="email" type="email" name="email" maxlength="150" value="<?= h($u['email']) ?>" required></div>
      <?php if ($erroDados): ?><p class="erro"><?= h($erroDados) ?></p><?php endif; ?>
      <button class="botao" type="submit" name="acao" value="dados">Salvar dados</button>
    </form>

    <form method="post">
      <h2>Alterar senha</h2>
      <div class="campo"><label for="senha_atual">Senha atual</label><input id="senha_atual" type="password" name="senha_atual" required></div>
      <div class="campo"><label for="senha_nova">Nova senha (mínimo 6 caracteres)</label><input id="senha_nova" type="password" name="senha_nova" required></div>
      <div class="campo"><label for="senha_confirma">Repita a nova senha</label><input id="senha_confirma" type="password" name="senha_confirma" required></div>
      <?php if ($erroSenha): ?><p class="erro"><?= h($erroSenha) ?></p><?php endif; ?>
      <button class="botao" type="submit" name="acao" value="senha">Alterar senha</button>
    </form>
  </div>

  <h2>Minhas avaliações</h2>
  <?php if (count($minhasAvaliacoes) === 0): ?>
    <p class="vazio">Você ainda não avaliou nenhuma peça. Abra um produto e conte o que achou.</p>
  <?php endif; ?>
  <?php foreach ($minhasAvaliacoes as $a): ?>
    <div class="minha-aval">
      <div>
        <a href="produto.php?id=<?= (int)$a['id'] ?>#avaliacoes"><strong><?= h($a['nome']) ?></strong></a>
        <?php if ($a['comentario']): ?><p class="item-meta"><?= h(mb_strimwidth($a['comentario'], 0, 140, '...')) ?></p><?php endif; ?>
      </div>
      <div class="minha-aval-nota">
        <span class="estrelas"><?= estrelas($a['nota']) ?></span>
        <small class="item-meta"><?= date('d/m/Y', strtotime($a['avaliado_em'])) ?></small>
      </div>
    </div>
  <?php endforeach; ?>
</main>
<?php include 'includes/footer.php'; ?>
