CREATE DATABASE IF NOT EXISTS fio_e_trama CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fio_e_trama;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT uq_usuarios_email UNIQUE (email)
);

CREATE TABLE IF NOT EXISTS produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  categoria VARCHAR(50) NOT NULL,
  preco DECIMAL(10,2) NOT NULL,
  emoji VARCHAR(10) NOT NULL,

  CONSTRAINT uq_produtos_nome UNIQUE (nome)
);

CREATE TABLE IF NOT EXISTS favoritos (
  usuario_id INT NOT NULL,
  produto_id INT NOT NULL,
  PRIMARY KEY (usuario_id, produto_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,

  PRIMARY KEY (usuario_id, produto_id),

CONSTRAINT fk_favoritos_usuario
    FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id)
    ON DELETE CASCADE,

CONSTRAINT fk_favoritos_produto
    FOREIGN KEY (produto_id)
    REFERENCES produtos(id)
    ON DELETE CASCADE
);

-- Carrinho de compras (um item por usuário + produto + tamanho)
CREATE TABLE IF NOT EXISTS carrinho (
  usuario_id INT NOT NULL,
  produto_id INT NOT NULL,
  tamanho VARCHAR(10) NOT NULL,
  quantidade INT NOT NULL DEFAULT 1,
  PRIMARY KEY (usuario_id, produto_id, tamanho),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,

  PRIMARY KEY (usuario_id, produto_id, tamanho),

CONSTRAINT fk_carrinho_usuario
    FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id)
    ON DELETE CASCADE,

CONSTRAINT fk_carrinho_produto
    FOREIGN KEY (produto_id)
    REFERENCES produtos(id)
    ON DELETE CASCADE
);

-- Pedidos finalizados no checkout
CREATE TABLE IF NOT EXISTS pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  frete DECIMAL(10,2) NOT NULL DEFAULT 0,
  desconto DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  cupom VARCHAR(30) NULL,
  forma_pagamento VARCHAR(20) NOT NULL,
  cep CHAR(8) NOT NULL,
  rua VARCHAR(150) NOT NULL,
  numero VARCHAR(10) NOT NULL,
  complemento VARCHAR(80) NULL,
  bairro VARCHAR(80) NOT NULL,
  cidade VARCHAR(80) NOT NULL,
  estado CHAR(2) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Confirmado',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),

  CONSTRAINT fk_pedidos_usuario
    FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id)
);

-- Itens de cada pedido (guarda nome e preço da hora da compra)
CREATE TABLE IF NOT EXISTS pedido_itens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  produto_id INT NOT NULL,
  nome_produto VARCHAR(100) NOT NULL,
  tamanho VARCHAR(10) NOT NULL,
  quantidade INT NOT NULL,
  preco_unitario DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id),

  CONSTRAINT fk_pedido_itens_pedido
    FOREIGN KEY (pedido_id)
    REFERENCES pedidos(id)
    ON DELETE CASCADE,

CONSTRAINT fk_pedido_itens_produto
    FOREIGN KEY (produto_id)
    REFERENCES produtos(id)
);

-- Cupons de desconto de cada usuário (uso único)
CREATE TABLE IF NOT EXISTS cupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  codigo VARCHAR(30) NOT NULL,
  percentual DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  usado TINYINT(1) NOT NULL DEFAULT 0,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  usado_em DATETIME NULL,
  pedido_id INT NULL,
  UNIQUE KEY (usuario_id, codigo),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE SET NULL,

  CONSTRAINT uq_cupons_usuario_codigo
    UNIQUE (usuario_id, codigo),

CONSTRAINT fk_cupons_usuario
    FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id)
    ON DELETE CASCADE,

CONSTRAINT fk_cupons_pedido
    FOREIGN KEY (pedido_id)
    REFERENCES pedidos(id)
    ON DELETE SET NULL
);

-- Avaliações: cada usuário avalia cada produto uma vez
CREATE TABLE IF NOT EXISTS avaliacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  produto_id INT NOT NULL,
  nota TINYINT NOT NULL,
  comentario VARCHAR(500) NULL,
  avaliado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY (usuario_id, produto_id),
  CONSTRAINT chk_nota CHECK (nota BETWEEN 1 AND 5),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,

  CONSTRAINT uq_avaliacoes_usuario_produto
    UNIQUE (usuario_id, produto_id),

CONSTRAINT chk_avaliacoes_nota
    CHECK (nota BETWEEN 1 AND 5),

CONSTRAINT fk_avaliacoes_usuario
    FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id)
    ON DELETE CASCADE,

CONSTRAINT fk_avaliacoes_produto
    FOREIGN KEY (produto_id)
    REFERENCES produtos(id)
    ON DELETE CASCADE
);

INSERT INTO produtos (nome, categoria, preco, emoji) VALUES
('Vestido Floral Midi', 'Vestidos', 189.90, '👗'),
('Vestido Preto Clássico', 'Vestidos', 229.90, '👗'),
('Camiseta Oversized', 'Camisetas', 79.90, '👕'),
('Camiseta Básica Branca', 'Camisetas', 49.90, '👕'),
('Calça Jeans Reta', 'Calças', 159.90, '👖'),
('Calça de Alfaiataria', 'Calças', 199.90, '👖'),
('Jaqueta Jeans', 'Casacos', 249.90, '🧥'),
('Casaco de Lã', 'Casacos', 319.90, '🧥'),
('Tênis Urbano', 'Acessórios', 279.90, '👟'),
('Bolsa Transversal', 'Acessórios', 139.90, '👜'),
('Óculos de Sol', 'Acessórios', 99.90, '🕶️'),
('Chapéu Bucket', 'Acessórios', 69.90, '🧢');
