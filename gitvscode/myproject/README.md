# Azura Project — Sistema Full Stack

Projeto desenvolvido no curso técnico (SENAI 2026) integrando **Front-end**, **API em Node.js** e **Banco de Dados MySQL (XAMPP)** para gerenciamento de usuários, catálogo de produtos e registro de compras.

---

## Tecnologias Utilizadas

* **Front-end:** HTML5, CSS3, JavaScript
* **Back-end:** Node.js, Express, Dotenv, MySQL2
* **Banco de Dados:** MySQL (via XAMPP / phpMyAdmin)

---

## Estrutura do Projeto

```text
myproject/
├── Azura-Project-main/   # Arquivos do Front-end (HTML, CSS, JS)
├── servidor/             # API Back-end em Node.js (servidor.js)
├── docs/                 # Imagens dos diagramas (DER / Modelo Lógico)
├── azura.sql             # Script de criação do banco de dados
└── .gitignore            # Arquivos ignorados (node_modules e .env)
```

---

## Como Executar o Projeto Localmente

### 1. Configurar o Banco de Dados (XAMPP)
1. Abra o **XAMPP Control Panel** e inicie os módulos **Apache** e **MySQL**.
2. Acesse o **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Importe o arquivo `azura.sql` (que criará o banco `empresa_internacional` e suas tabelas).

### 2. Iniciar o Servidor Back-end (API)
1. Abra o terminal na pasta `servidor`:
   ```bash
   cd servidor
   npm install
   ```
2. Configure o arquivo `.env` dentro de `servidor/` com os dados do seu MySQL:
   ```env
   DB_HOST=localhost
   DB_USER=root
   DB_PASSWORD=
   DB_NAME=empresa_internacional
   ```
3. Inicie o servidor:
   ```bash
   node servidor.js
   ```

### 3. Iniciar o Front-end
1. Em um novo terminal, entre na pasta do front-end e inicie o servidor estático:
   ```bash
   cd Azura-Project-main
   npm start
   ```

---

## Modelagem de Dados (`empresa_internacional`)

### 1. MER — Modelo Entidade-Relacionamento (Conceitual)

#### Entidades e Atributos
* **USUÁRIO:** Representa os usuários cadastrados que acessam e realizam compras no sistema.
  * *Atributos:* `id_usuario` (identificador), `nome`, `email` (único), `senha`.
* **PRODUTOS:** Representa os itens disponíveis no catálogo/estoque (sem duplicidade de nome, marca e cor).
  * *Atributos:* `id_produto` (identificador), `nome_produto`, `marca`, `qtd`, `cor`, `preco`.

#### Relacionamentos e Cardinalidade
* **USUÁRIO — [COMPRA] — PRODUTOS:**
  * Um **usuário** pode realizar **várias compras** `(1:N)`, e cada compra pertence a um único usuário.
  * Um **produto** pode estar vinculado a **várias compras** `(1:N)`, e cada registro de compra referencia um produto.
  * *Restrição de unicidade:* Um mesmo usuário não pode registrar duas compras idênticas do mesmo produto na mesma data.
  * *Atributos do relacionamento Compra:* `id_compra` (identificador), `qtd_compra`, `data_compra`.

---

### 2. DER — Diagrama Entidade-Relacionamento

<img width="519" height="305" alt="Captura de tela 2026-12-02 160649" src="https://github.com/user-attachments/assets/2cbe8dbf-0b0f-4d5a-8a74-a8e9a91d2365" />

---

### 3. Modelo Lógico / Relacional

```mermaid
erDiagram
    usuario ||--o{ compra : "realiza (1:N)"
    produtos ||--o{ compra : "contem (1:N)"

    usuario {
        INT id_usuario PK
        VARCHAR nome
        VARCHAR email UK
        VARCHAR senha
    }

    produtos {
        INT id_produto PK
        VARCHAR nome_produto UK
        VARCHAR marca UK
        INT qtd
        INT cor UK
        DECIMAL preco
    }

    compra {
        INT id_compra PK
        INT id_usuario FK, UK
        INT id_produto FK, UK
        INT qtd_compra
        DATE data_compra UK
    }
```

---

## Scripts SQL (DDL e DML)

### DDL — Definição da Estrutura
```sql
CREATE DATABASE empresa_internacional;
USE empresa_internacional;

CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(50) NOT NULL,
    senha VARCHAR(100) NOT NULL
);

CREATE TABLE produtos (
    id_produto INT AUTO_INCREMENT PRIMARY KEY,
    nome_produto VARCHAR(100) NOT NULL,
    marca VARCHAR(100) NOT NULL,
    qtd INT NOT NULL,
    cor INT NOT NULL,
    preco DECIMAL(10, 2) NOT NULL
);

CREATE TABLE compra (
    id_compra INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_produto INT NOT NULL,
    qtd_compra INT NOT NULL,
    data_compra DATE NOT NULL
);

-- Chaves Estrangeiras (FK)
ALTER TABLE compra
ADD CONSTRAINT fk_compra_usuario
FOREIGN KEY (id_usuario) 
REFERENCES usuario(id_usuario);

ALTER TABLE compra
ADD CONSTRAINT fk_compra_produtos
FOREIGN KEY (id_produto) 
REFERENCES produtos(id_produto);

-- Chaves Únicas (UNIQUE)
ALTER TABLE usuario
ADD CONSTRAINT uk_usuario_unico UNIQUE (email);

ALTER TABLE produtos
ADD CONSTRAINT uk_produto_unico UNIQUE (nome_produto, marca, cor);

ALTER TABLE compra
ADD CONSTRAINT uk_compra_unica UNIQUE (id_usuario, id_produto, data_compra);
```

### DML — Manipulação de Dados (Exemplos)
```sql
USE empresa_internacional;

-- Inserção de dados
INSERT INTO usuario (nome, email, senha) VALUES 
('Ana Silva', 'ana.silva@email.com', '123456'),
('Carlos Souza', 'carlos.souza@email.com', 'senha123');

INSERT INTO produtos (nome_produto, marca, qtd, cor, preco) VALUES 
('Notebook Pro 15', 'AzuraTech', 20, 1, 4500.00),
('Mouse Sem Fio', 'AzuraTech', 50, 2, 120.50);

INSERT INTO compra (id_usuario, id_produto, qtd_compra, data_compra) VALUES 
(1, 1, 1, '2026-12-02'),
(2, 2, 2, '2026-12-02');

-- Consulta relacional
SELECT 
    c.id_compra,
    u.nome AS cliente,
    p.nome_produto,
    c.qtd_compra,
    (c.qtd_compra * p.preco) AS valor_total,
    c.data_compra
FROM compra c
INNER JOIN usuario u ON c.id_usuario = u.id_usuario
INNER JOIN produtos p ON c.id_produto = p.id_produto;

-- Atualização e exclusão
UPDATE produtos SET qtd = qtd - 1 WHERE id_produto = 1;
DELETE FROM compra WHERE id_compra = 2;
```

Prototipagem:

---

<img width="1892" height="866" alt="Captura de tela 2026-12-07 223007" src="https://github.com/user-attachments/assets/1d19607b-6ccf-405e-89e1-7b341e2dd11a" />

---
<img width="1895" height="866" alt="Captura de tela 2026-12-07 223053" src="https://github.com/user-attachments/assets/fc188549-477d-46e9-bd81-9152557048de" />


