CREATE DATABASE IF NOT EXISTS fio_e_trama CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fio_e_trama;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  categoria VARCHAR(50) NOT NULL,
  preco DECIMAL(10,2) NOT NULL,
  emoji VARCHAR(10) NOT NULL
);

CREATE TABLE IF NOT EXISTS favoritos (
  usuario_id INT NOT NULL,
  produto_id INT NOT NULL,
  PRIMARY KEY (usuario_id, produto_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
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
