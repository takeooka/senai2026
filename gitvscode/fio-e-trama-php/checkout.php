<?php
require 'conexao.php';
require 'includes/funcoes.php';
exigeLogin();
$uid = $_SESSION['usuario_id'];

$itens = itensCarrinho($pdo);
if (count($itens) === 0) { header('Location: carrinho.php'); exit; }

$estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
$pagamentos = [
    'pix'    => ['Pix', 'Aprovação imediata'],
    'cartao' => ['Cartão de crédito', 'Em até 3x sem juros'],
    'boleto' => ['Boleto bancário', 'Vence em 3 dias úteis'],
];

function post($campo) { return h($_POST[$campo] ?? ''); }

$acao = $_POST['acao'] ?? '';
$erros = [];
$aviso = mensagem();

// ----- cupom: vem do banco, é do usuário e é aplicado automaticamente -----
$cupom = cupomDisponivel($pdo);
if ($acao === 'remover_cupom') $_SESSION['sem_cupom'] = true;
if ($acao === 'usar_cupom') unset($_SESSION['sem_cupom']);
$usarCupom = $cupom && empty($_SESSION['sem_cupom']);
$percentual = $cupom ? (float)$cupom['percentual'] : 0;

// ----- totais (sempre calculados aqui no servidor, a partir do banco) -----
$subtotal = subtotalDe($itens);
$desconto = $usarCupom ? round($subtotal * $percentual / 100, 2) : 0.0;
$frete = freteDe($subtotal);
$total = $subtotal - $desconto + $frete;

// ----- finalizar compra -----
if ($acao === 'finalizar') {
    $cep    = preg_replace('/\D/', '', $_POST['cep'] ?? '');
    $rua    = trim($_POST['rua'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $compl  = trim($_POST['complemento'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = $_POST['estado'] ?? '';
    $forma  = $_POST['pagamento'] ?? '';

    if (strlen($cep) !== 8) $erros[] = 'Digite um CEP com 8 números.';
    if ($rua === '' || $numero === '' || $bairro === '' || $cidade === '') $erros[] = 'Preencha rua, número, bairro e cidade.';
    if (!in_array($estado, $estados, true)) $erros[] = 'Escolha o estado.';
    if (!isset($pagamentos[$forma])) $erros[] = 'Escolha a forma de pagamento.';

    if (!$erros) {
        try {
            $pdo->beginTransaction();

            $pdo->prepare('
                INSERT INTO pedidos (usuario_id, subtotal, frete, desconto, total, cupom, forma_pagamento,
                                     cep, rua, numero, complemento, bairro, cidade, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([
                $uid, $subtotal, $frete, $desconto, $total, $usarCupom ? $cupom['codigo'] : null, $forma,
                $cep, mb_substr($rua, 0, 150), mb_substr($numero, 0, 10), $compl !== '' ? mb_substr($compl, 0, 80) : null,
                mb_substr($bairro, 0, 80), mb_substr($cidade, 0, 80), $estado
            ]);
            $pedidoId = $pdo->lastInsertId();

            $ins = $pdo->prepare('
                INSERT INTO pedido_itens (pedido_id, produto_id, nome_produto, tamanho, quantidade, preco_unitario)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            foreach ($itens as $it) {
                $ins->execute([$pedidoId, $it['id'], $it['nome'], $it['tamanho'], $it['quantidade'], $it['preco']]);
            }

            // "queima" o cupom: só funciona se ele ainda não tiver sido usado (uso único)
            if ($usarCupom) {
                $upd = $pdo->prepare('UPDATE cupons SET usado = 1, usado_em = NOW(), pedido_id = ?
                                      WHERE id = ? AND usuario_id = ? AND usado = 0');
                $upd->execute([$pedidoId, $cupom['id'], $uid]);
                if ($upd->rowCount() !== 1) throw new Exception('cupom');
            }

            $pdo->prepare('DELETE FROM carrinho WHERE usuario_id = ?')->execute([$uid]);
            $pdo->commit();

            unset($_SESSION['sem_cupom']);
            header('Location: pedido.php?id=' . $pedidoId . '&novo=1');
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getMessage() === 'cupom') {
                $_SESSION['msg'] = 'Esse cupom já tinha sido utilizado, por isso o total foi atualizado. Confira e confirme de novo.';
                header('Location: checkout.php');
                exit;
            }
            $erros[] = 'Não foi possível finalizar a compra. Tente novamente.';
        }
    }
}

$formaSel = $_POST['pagamento'] ?? 'pix';

$lateralRotulo = 'Checkout';
$lateralTitulo = 'Quase lá.';
$lateralTexto  = 'Informe o endereço de entrega e escolha como quer pagar.';
include 'includes/header.php';
?>
<main class="pagina">
  <h1>Finalizar compra</h1>

  <?php if ($aviso): ?><div class="caixa-ok"><?= h($aviso) ?></div><?php endif; ?>
  <?php if ($erros): ?>
    <div class="caixa-erro"><?php foreach ($erros as $e): ?><div><?= h($e) ?></div><?php endforeach; ?></div>
  <?php endif; ?>

  <form method="post" class="checkout">
    <button type="submit" name="acao" value="finalizar" class="oculto" tabindex="-1" aria-hidden="true"></button>

    <section>
      <h2>Entrega</h2>
      <div class="campos">
        <div class="campo c2"><label for="cep">CEP</label><input id="cep" name="cep" inputmode="numeric" maxlength="9" placeholder="00000-000" value="<?= post('cep') ?>"></div>
        <div class="campo c4"><label for="rua">Rua</label><input id="rua" name="rua" maxlength="150" value="<?= post('rua') ?>"></div>
        <div class="campo c2"><label for="numero">Número</label><input id="numero" name="numero" maxlength="10" value="<?= post('numero') ?>"></div>
        <div class="campo c4"><label for="complemento">Complemento (opcional)</label><input id="complemento" name="complemento" maxlength="80" value="<?= post('complemento') ?>"></div>
        <div class="campo c3"><label for="bairro">Bairro</label><input id="bairro" name="bairro" maxlength="80" value="<?= post('bairro') ?>"></div>
        <div class="campo c2"><label for="cidade">Cidade</label><input id="cidade" name="cidade" maxlength="80" value="<?= post('cidade') ?>"></div>
        <div class="campo c1"><label for="estado">UF</label>
          <select id="estado" name="estado">
            <option value="">--</option>
            <?php foreach ($estados as $uf): ?>
              <option value="<?= $uf ?>" <?= (($_POST['estado'] ?? '') === $uf) ? 'selected' : '' ?>><?= $uf ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <h2 style="margin-top:44px">Pagamento</h2>
      <div class="pagamentos">
        <?php foreach ($pagamentos as $chave => [$titulo, $desc]): ?>
          <label class="pagamento">
            <input type="radio" name="pagamento" value="<?= $chave ?>" <?= $formaSel === $chave ? 'checked' : '' ?>>
            <span><strong><?= $titulo ?></strong><small><?= $desc ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
      <p class="dica">Este é um projeto escolar: o pagamento é simulado e nenhum dado de cartão é coletado.</p>
    </section>

    <aside class="resumo">
      <h2>Seu pedido</h2>
      <?php foreach ($itens as $it): ?>
        <div class="linha mini">
          <span><?= (int)$it['quantidade'] ?>x <?= h($it['nome']) ?> (<?= h($it['tamanho']) ?>)</span>
          <span><?= dinheiro($it['preco'] * $it['quantidade']) ?></span>
        </div>
      <?php endforeach; ?>

      <div class="cupom-area">
        <?php if ($usarCupom): ?>
          <div class="cupom-ok">
            <span>Cupom <?= h($cupom['codigo']) ?> aplicado (<?= (int)$percentual ?>%)</span>
            <button type="submit" name="acao" value="remover_cupom" formnovalidate class="link-acao">Remover</button>
          </div>
        <?php elseif ($cupom): ?>
          <div class="cupom-ok">
            <span>Você tem o cupom <?= h($cupom['codigo']) ?> (<?= (int)$percentual ?>%)</span>
            <button type="submit" name="acao" value="usar_cupom" formnovalidate class="link-acao">Aplicar</button>
          </div>
        <?php else: ?>
          <p class="dica">Você não tem cupons disponíveis.</p>
        <?php endif; ?>
      </div>

      <div class="linha"><span>Subtotal</span><span><?= dinheiro($subtotal) ?></span></div>
      <?php if ($desconto > 0): ?>
        <div class="linha desconto"><span>Desconto (<?= (int)$percentual ?>%)</span><span>- <?= dinheiro($desconto) ?></span></div>
      <?php endif; ?>
      <div class="linha"><span>Frete</span><span><?= $frete > 0 ? dinheiro($frete) : 'Grátis' ?></span></div>
      <div class="linha total"><span>Total</span><span><?= dinheiro($total) ?></span></div>

      <button class="botao" type="submit" name="acao" value="finalizar">Confirmar pedido</button>
      <a class="link-continuar" href="carrinho.php">Voltar ao carrinho</a>
    </aside>
  </form>
</main>
<?php include 'includes/footer.php'; ?>
