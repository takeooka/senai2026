# Noiré — Loja de Moda

Site de moda com cadastro, login e lista de favoritos, desenvolvido em **PHP** com banco de dados **MySQL** (XAMPP).

## Objetivo do cadastro

Ao se cadastrar, o usuário consegue:

- **Montar sua lista** de peças favoritas e acessá-la de qualquer lugar
- **Ganhar 10% de desconto** na primeira compra (cupom `BEMVINDO10`)
- **Ter sua conta** com e-mail e senha para continuar de onde parou

## Funcionalidades

- Cadastro de usuário com validação (campos obrigatórios, e-mail válido, senha mínima de 6 caracteres, confirmação de senha e e-mail único)
- Login e logout com sessão (`$_SESSION`)
- Senha criptografada com `password_hash()` e conferida com `password_verify()`
- Catálogo de produtos com filtro por categoria
- Favoritar e desfavoritar peças (somente usuários logados)
- Página "Minha lista" protegida por login
- Proteção contra SQL Injection (consultas com `prepare`) e XSS (`htmlspecialchars`)

## Tecnologias

- PHP 8 (PDO)
- MySQL / MariaDB
- HTML5 e CSS3
- XAMPP (Apache + MySQL)

## Como executar

1. Abra o **XAMPP Control Panel** e inicie o **Apache** e o **MySQL**.
2. Copie a pasta do projeto para `C:\xampp\htdocs\`.
3. Acesse `http://localhost/phpmyadmin`, vá na aba **Importar**, escolha o arquivo `banco.sql` e clique em **Importar**.
4. Abra no navegador: `http://localhost/fio-e-trama-php/`

> Se o MySQL do seu XAMPP tiver senha, altere a variável `$senha` no arquivo `conexao.php`.

## Estrutura de pastas

```
fio-e-trama-php/
├── banco.sql          # DDL + DML (criação e carga do banco)
├── conexao.php        # conexão PDO, sessão e funções auxiliares
├── index.php          # página inicial e catálogo
├── cadastro.php       # cadastro de usuário
├── login.php          # login
├── logout.php         # encerra a sessão
├── favoritos.php      # lista de favoritos do usuário
├── favoritar.php      # adiciona/remove um favorito
├── style.css          # estilos
├── img/               # imagens (hero.jpg e produtos/ID.jpg)
└── includes/
    ├── header.php     # barra lateral e menu
    ├── footer.php
    └── card.php       # card de produto
```

---

## 1. MER — Modelo Entidade-Relacionamento (conceitual)

### Entidades e atributos

**USUÁRIO**

| Atributo | Descrição | Identificador |
|---|---|---|
| id | Código do usuário | Sim (chave primária) |
| nome | Nome completo | Não |
| email | E-mail de acesso (único) | Não |
| senha | Senha criptografada | Não |
| criado_em | Data e hora do cadastro | Não |

**PRODUTO**

| Atributo | Descrição | Identificador |
|---|---|---|
| id | Código do produto | Sim (chave primária) |
| nome | Nome da peça | Não |
| categoria | Categoria (Vestidos, Camisetas, Calças, Casacos, Acessórios) | Não |
| preco | Preço de venda | Não |
| emoji | Ícone exibido quando o produto não tem foto | Não |

### Relacionamento

**FAVORITA** (Usuário — Produto)

- Um **usuário** pode favoritar **vários produtos** (0,N).
- Um **produto** pode ser favoritado por **vários usuários** (0,N).
- Cardinalidade: **N:N** (muitos para muitos).
- Como o relacionamento é N:N, ele vira uma **tabela associativa** no modelo lógico: `favoritos`.

### Regras de negócio

- O e-mail do usuário deve ser único.
- A senha nunca é armazenada em texto puro.
- Um usuário não pode favoritar o mesmo produto duas vezes.
- Somente usuários logados podem favoritar produtos e acessar a lista.
- Se um usuário ou produto for excluído, seus favoritos também são excluídos.

---

## 2. DER — Diagrama Entidade-Relacionamento

> O diagrama abaixo é renderizado automaticamente pelo GitHub.

```mermaid
erDiagram
    USUARIOS ||--o{ FAVORITOS : "salva"
    PRODUTOS ||--o{ FAVORITOS : "e salvo em"

    USUARIOS {
        int id PK
        varchar nome
        varchar email UK
        varchar senha
        timestamp criado_em
    }

    PRODUTOS {
        int id PK
        varchar nome
        varchar categoria
        decimal preco
        varchar emoji
    }

    FAVORITOS {
        int usuario_id PK, FK
        int produto_id PK, FK
    }
```

**Legenda:** `PK` = chave primária · `FK` = chave estrangeira · `UK` = valor único

### Modelo lógico (resumo)

```
usuarios  (id, nome, email, senha, criado_em)
produtos  (id, nome, categoria, preco, emoji)
favoritos (usuario_id, produto_id)
            usuario_id -> usuarios.id
            produto_id -> produtos.id
```

---

## 3. DDL — Linguagem de Definição de Dados

```sql
CREATE DATABASE IF NOT EXISTS fio_e_trama
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE fio_e_trama;

-- Tabela de usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nome      VARCHAR(100) NOT NULL,
    email     VARCHAR(150) NOT NULL UNIQUE,
    senha     VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de produtos
CREATE TABLE IF NOT EXISTS produtos (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nome      VARCHAR(100) NOT NULL,
    categoria VARCHAR(50)  NOT NULL,
    preco     DECIMAL(10,2) NOT NULL,
    emoji     VARCHAR(10)  NOT NULL
);

-- Tabela associativa (relacionamento N:N entre usuários e produtos)
CREATE TABLE IF NOT EXISTS favoritos (
    usuario_id INT NOT NULL,
    produto_id INT NOT NULL,
    PRIMARY KEY (usuario_id, produto_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);
```

---

## 4. DML — Linguagem de Manipulação de Dados

### 4.1 Carga inicial de produtos (INSERT)

```sql
INSERT INTO produtos (nome, categoria, preco, emoji) VALUES
('Vestido Floral Midi',     'Vestidos',   189.90, '👗'),
('Vestido Preto Clássico',  'Vestidos',   229.90, '👗'),
('Camiseta Oversized',      'Camisetas',   79.90, '👕'),
('Camiseta Básica Branca',  'Camisetas',   49.90, '👕'),
('Calça Jeans Reta',        'Calças',     159.90, '👖'),
('Calça de Alfaiataria',    'Calças',     199.90, '👖'),
('Jaqueta Jeans',           'Casacos',    249.90, '🧥'),
('Casaco de Lã',            'Casacos',    319.90, '🧥'),
('Tênis Urbano',            'Acessórios', 279.90, '👟'),
('Bolsa Transversal',       'Acessórios', 139.90, '👜'),
('Óculos de Sol',           'Acessórios',  99.90, '🕶️'),
('Chapéu Bucket',           'Acessórios',  69.90, '🧢');
```

### 4.2 Comandos usados pelo sistema

**Cadastro de usuário** (`cadastro.php`)

```sql
-- Verifica se o e-mail já existe
SELECT id FROM usuarios WHERE email = ?;

-- Insere o novo usuário (a senha é gravada já criptografada pelo PHP com password_hash)
INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?);
```

**Login** (`login.php`)

```sql
-- Busca o usuário pelo e-mail; a senha é conferida no PHP com password_verify
SELECT * FROM usuarios WHERE email = ?;
```

**Catálogo** (`index.php`)

```sql
-- Lista de categorias para os filtros
SELECT DISTINCT categoria FROM produtos ORDER BY categoria;

-- Todos os produtos
SELECT * FROM produtos;

-- Produtos de uma categoria
SELECT * FROM produtos WHERE categoria = ?;

-- IDs dos produtos favoritados pelo usuário logado
SELECT produto_id FROM favoritos WHERE usuario_id = ?;
```

**Favoritar e desfavoritar** (`favoritar.php`)

```sql
-- Verifica se já é favorito
SELECT 1 FROM favoritos WHERE usuario_id = ? AND produto_id = ?;

-- Adiciona aos favoritos (somente se o produto existir)
INSERT INTO favoritos (usuario_id, produto_id)
SELECT ?, id FROM produtos WHERE id = ?;

-- Remove dos favoritos
DELETE FROM favoritos WHERE usuario_id = ? AND produto_id = ?;
```

**Minha lista** (`favoritos.php`) — consulta com JOIN

```sql
SELECT p.*
FROM produtos p
JOIN favoritos f ON f.produto_id = p.id
WHERE f.usuario_id = ?;
```

### 4.3 Exemplos de UPDATE e DELETE

```sql
-- Alterar o preço de um produto
UPDATE produtos SET preco = 169.90 WHERE id = 5;

-- Alterar o nome de um usuário
UPDATE usuarios SET nome = 'Maria Souza' WHERE id = 1;

-- Remover um produto (os favoritos dele são removidos automaticamente por ON DELETE CASCADE)
DELETE FROM produtos WHERE id = 12;

-- Remover um usuário (os favoritos dele também são removidos)
DELETE FROM usuarios WHERE id = 1;
```

### 4.4 Consultas de apoio

```sql
-- Quantos favoritos cada produto tem (do mais ao menos favoritado)
SELECT p.nome, COUNT(f.usuario_id) AS total_favoritos
FROM produtos p
LEFT JOIN favoritos f ON f.produto_id = p.id
GROUP BY p.id, p.nome
ORDER BY total_favoritos DESC;

-- Quantas peças cada usuário salvou
SELECT u.nome, COUNT(f.produto_id) AS pecas_salvas
FROM usuarios u
LEFT JOIN favoritos f ON f.usuario_id = u.id
GROUP BY u.id, u.nome;
```

---

Prototipagem: 
<img width="1892" height="866" alt="Captura de tela 2026-12-07 223007" src="https://github.com/user-attachments/assets/a977db22-0e6f-495f-a6e4-f89bd8702625" />
<img width="1895" height="866" alt="Captura de tela 2026-12-07 223053" src="https://github.com/user-attachments/assets/af6b40f3-7861-412a-9794-ae18c9a1ad54" />



## Observações de segurança

- As senhas são gravadas com `password_hash()` (algoritmo bcrypt) e nunca em texto puro.
- Todas as consultas usam **prepared statements** (PDO), o que evita SQL Injection.
- Toda saída de dados na tela usa `htmlspecialchars()`, o que evita XSS.
- Páginas restritas (`favoritos.php` e `favoritar.php`) exigem login.

## Autor

Projeto desenvolvido para o curso do **SENAI** — grupo Azura.


o site roda aqui: http://localhost/fio-e-trama-php/
