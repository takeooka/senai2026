<?php
// Conexão com o MySQL do XAMPP (usuário padrão: root, sem senha)
session_start();

$host = 'localhost';
$banco = 'fio_e_trama';
$usuario = 'root';
$senha = '';

// Nome da marca (troque aqui e muda no site todo)
$nomeSite = 'Noiré';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$banco;charset=utf8mb4", $usuario, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Erro ao conectar no banco. Verifique se o MySQL está ligado no XAMPP e se você importou o banco.sql.');
}

function logado() {
    return isset($_SESSION['usuario_id']);
}

function exigeLogin() {
    if (!logado()) {
        header('Location: login.php');
        exit;
    }
}

function h($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
