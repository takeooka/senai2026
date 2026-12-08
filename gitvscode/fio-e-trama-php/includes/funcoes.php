<?php
// Funções usadas pelo carrinho, checkout e pedidos

const CUPOM_BOAS_VINDAS = 'BEMVINDO10';
const DESCONTO_CUPOM    = 0.10;   // 10%
const FRETE_FIXO        = 19.90;
const FRETE_GRATIS_ACIMA = 300.00;

function dinheiro($v) {
    return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

// Procura a foto do produto em img/produtos/ID.jpg (ou png, jpeg, webp)
function imagemProduto($id) {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if (file_exists(__DIR__ . "/../img/produtos/$id.$ext")) return "img/produtos/$id.$ext";
    }
    return null;
}

// Foto do produto, ou o ícone cinza se não existir foto
function fotoProduto($p) {
    $img = imagemProduto($p['id']);
    if ($img) return '<img src="' . h($img) . '" alt="' . h($p['nome']) . '">';
    return '<span class="peca-emoji">' . h($p['emoji']) . '</span>';
}

function tamanhosDe($categoria) {
    if ($categoria === 'Acessórios') return ['Único'];
    if ($categoria === 'Calças')     return ['36', '38', '40', '42', '44'];
    return ['P', 'M', 'G', 'GG'];
}

function freteDe($subtotal) {
    return ($subtotal <= 0 || $subtotal >= FRETE_GRATIS_ACIMA) ? 0.0 : FRETE_FIXO;
}

function qtdCarrinho($pdo) {
    if (!logado()) return 0;
    $s = $pdo->prepare('SELECT COALESCE(SUM(quantidade), 0) FROM carrinho WHERE usuario_id = ?');
    $s->execute([$_SESSION['usuario_id']]);
    return (int)$s->fetchColumn();
}

function itensCarrinho($pdo) {
    $s = $pdo->prepare('
        SELECT p.id, p.nome, p.categoria, p.preco, p.emoji, c.tamanho, c.quantidade
        FROM carrinho c
        JOIN produtos p ON p.id = c.produto_id
        WHERE c.usuario_id = ?
        ORDER BY p.nome, c.tamanho
    ');
    $s->execute([$_SESSION['usuario_id']]);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}

function subtotalDe($itens) {
    $t = 0;
    foreach ($itens as $i) $t += $i['preco'] * $i['quantidade'];
    return round($t, 2);
}

function nomePagamento($chave) {
    $nomes = ['pix' => 'Pix', 'cartao' => 'Cartão de crédito', 'boleto' => 'Boleto bancário'];
    return $nomes[$chave] ?? $chave;
}

// Mensagem de uma só exibição (ex.: "Peça adicionada")
function mensagem() {
    $m = $_SESSION['msg'] ?? '';
    unset($_SESSION['msg']);
    return $m;
}

// Cria o cupom de boas-vindas (10%, uso único) para um usuário novo
function criarCupomBoasVindas($pdo, $usuarioId) {
    $pdo->prepare('INSERT INTO cupons (usuario_id, codigo, percentual) VALUES (?, ?, ?)')
        ->execute([$usuarioId, CUPOM_BOAS_VINDAS, DESCONTO_CUPOM * 100]);
}

// Cupom ainda não usado do usuário logado (ou null)
function cupomDisponivel($pdo) {
    if (!logado()) return null;
    $s = $pdo->prepare('SELECT * FROM cupons WHERE usuario_id = ? AND usado = 0 ORDER BY id LIMIT 1');
    $s->execute([$_SESSION['usuario_id']]);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}

// ★★★★☆ a partir de uma nota (aceita média, ex.: 4.3)
function estrelas($nota) {
    $c = max(0, min(5, (int)round($nota)));
    return str_repeat('★', $c) . str_repeat('☆', 5 - $c);
}

// "Maria Souza" -> "Maria S." (mostra só o necessário nas avaliações públicas)
function nomeCurto($nome) {
    $partes = preg_split('/\s+/', trim($nome));
    $curto = $partes[0];
    if (count($partes) > 1) $curto .= ' ' . mb_strtoupper(mb_substr(end($partes), 0, 1)) . '.';
    return $curto;
}

// Média e total de avaliações de todos os produtos (uma única consulta por página)
function resumoAvaliacoes($pdo) {
    static $resumo = null;
    if ($resumo === null) {
        $resumo = [];
        $linhas = $pdo->query('SELECT produto_id, AVG(nota) AS media, COUNT(*) AS total FROM avaliacoes GROUP BY produto_id');
        foreach ($linhas as $l) $resumo[$l['produto_id']] = $l;
    }
    return $resumo;
}
