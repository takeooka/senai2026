# Noiré — Loja de Moda

Site de moda com cadastro, login, lista de favoritos, **carrinho de compras e checkout**, desenvolvido em **PHP** com banco de dados **MySQL** (XAMPP).

## Objetivo do cadastro

Ao se cadastrar, o usuário consegue:

- **Montar sua lista** de peças favoritas e acessá-la de qualquer lugar
- **Comprar**: escolher tamanho, usar o carrinho, finalizar no checkout e acompanhar seus pedidos
- **Avaliar as peças**: dar nota de 1 a 5 e comentar, ajudando outros clientes
- **Gerenciar seu perfil**: editar nome e e-mail e trocar a senha
- **Receber automaticamente um cupom de 10%** (`BEMVINDO10`) para usar na primeira compra
- **Ter sua conta** com e-mail e senha para continuar de onde parou

## Funcionalidades

- Cadastro de usuário com validação (campos obrigatórios, e-mail válido, senha mínima de 6 caracteres, confirmação de senha e e-mail único)
- Login e logout com sessão (`$_SESSION`)
- Senha criptografada com `password_hash()` e conferida com `password_verify()`
- Catálogo de produtos com filtro por categoria
- Favoritar e desfavoritar peças (somente usuários logados)
- **Página do produto** com escolha de tamanho e quantidade
- **Carrinho de compras** salvo no banco: adicionar, alterar quantidade e remover
- **Checkout** com endereço de entrega, forma de pagamento (simulada), cupom de desconto e frete
- **Pedidos** gravados no banco, com histórico ("Meus pedidos") e detalhes de cada compra
- **Avaliações** dos produtos: qualquer visitante lê, só usuário logado escreve (uma por produto, com edição e exclusão); a média aparece nos cards do catálogo
- **Perfil** do usuário: dados da conta, edição de nome e e-mail, troca de senha (exige a senha atual) e resumo de pedidos, favoritos e avaliações
- **Cupom de boas-vindas**: todo novo cadastro recebe o cupom `BEMVINDO10` (10% de desconto), gravado no banco, aplicado automaticamente no checkout e de **uso único**
- Frete de R$ 19,90 (grátis acima de R$ 300,00)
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
   - Se você já tinha importado a versão antiga do banco, importe nesta ordem só os arquivos de atualização, que adicionam as tabelas novas sem apagar nada: primeiro o `atualizacao_carrinho.sql` e depois o `atualizacao_cupons.sql` e por fim o `atualizacao_avaliacoes.sql`.
4. Abra no navegador: `http://localhost/fio-e-trama-php/`

> Se o MySQL do seu XAMPP tiver senha, altere a variável `$senha` no arquivo `conexao.php`.

## Estrutura de pastas

```
fio-e-trama-php/
├── banco.sql                 # DDL + DML (criação e carga do banco)
├── atualizacao_carrinho.sql  # só as tabelas do carrinho e pedidos
├── atualizacao_cupons.sql    # só a tabela de cupons
├── atualizacao_avaliacoes.sql # só a tabela de avaliações
├── conexao.php               # conexão PDO, sessão e funções auxiliares
├── index.php                 # página inicial e catálogo
├── produto.php               # detalhes do produto (tamanho e quantidade)
├── carrinho.php              # carrinho de compras
├── carrinho_acao.php         # adicionar, atualizar e remover itens
├── checkout.php              # endereço, pagamento, cupom e confirmação
├── pedido.php                # detalhes de um pedido
├── pedidos.php               # histórico de pedidos
├── perfil.php                # conta do usuário (dados, senha, resumo)
├── avaliar.php               # salva ou exclui uma avaliação
├── cadastro.php              # cadastro de usuário
├── login.php / logout.php    # acesso e saída
├── favoritos.php             # lista de favoritos
├── favoritar.php             # adiciona/remove um favorito
├── style.css                 # estilos gerais
├── carrinho.css              # estilos do produto, carrinho e checkout
├── img/                      # imagens (hero.jpg e produtos/ID.jpg)
└── includes/
    ├── header.php            # barra lateral e menu
    ├── footer.php
    ├── card.php              # card de produto
    └── funcoes.php           # funções do carrinho, frete e formatação
```

---

## 1. MER — Modelo Entidade-Relacionamento (conceitual)

### Entidades e atributos

**USUÁRIO**: id (identificador), nome, email (único), senha (criptografada), criado_em

**PRODUTO**: id (identificador), nome, categoria, preco, emoji

**PEDIDO**: id (identificador), subtotal, frete, desconto, total, cupom, forma_pagamento, endereço de entrega (cep, rua, numero, complemento, bairro, cidade, estado), status, criado_em

**CUPOM**: id (identificador), codigo, percentual, usado, criado_em, usado_em

**AVALIAÇÃO**: id (identificador), nota (1 a 5), comentario, avaliado_em

### Relacionamentos

| Relacionamento | Entidades | Cardinalidade | Como vira tabela |
|---|---|---|---|
| **Favorita** | Usuário — Produto | N:N (0,N) — (0,N) | Tabela associativa `favoritos` |
| **Coloca no carrinho** | Usuário — Produto | N:N (0,N) — (0,N) | Tabela associativa `carrinho` (com atributos `tamanho` e `quantidade`) |
| **Realiza** | Usuário — Pedido | 1:N (1,1) — (0,N) | Chave estrangeira `usuario_id` em `pedidos` |
| **Contém** | Pedido — Produto | N:N (1,N) — (0,N) | Tabela associativa `pedido_itens` (com `tamanho`, `quantidade` e `preco_unitario`) |
| **Recebe** | Usuário — Cupom | 1:N (1,1) — (0,N) | Chave estrangeira `usuario_id` em `cupons` |
| **Usa** | Pedido — Cupom | 1:1 (0,1) — (0,1) | Chave estrangeira `pedido_id` em `cupons` (preenchida quando o cupom é usado) |
| **Avalia** | Usuário — Produto | N:N (0,N) — (0,N) | Tabela associativa `avaliacoes` (com `nota`, `comentario` e `avaliado_em`) |

### Regras de negócio

- O e-mail do usuário deve ser único.
- A senha nunca é armazenada em texto puro.
- Um usuário não pode favoritar o mesmo produto duas vezes.
- Somente usuários logados podem favoritar, usar o carrinho e comprar.
- O mesmo produto em tamanhos diferentes ocupa linhas diferentes no carrinho; no mesmo tamanho, a quantidade é somada (máximo de 10).
- O tamanho aceito depende da categoria (roupas: P, M, G, GG; calças: 36 a 44; acessórios: Único).
- Frete de R$ 19,90, grátis em compras a partir de R$ 300,00.
- Todo novo usuário recebe automaticamente o cupom `BEMVINDO10` (10% de desconto), gravado junto com o cadastro.
- O cupom é de **uso único**: ao finalizar o pedido ele é marcado como usado e não pode ser reaproveitado.
- O cupom é aplicado automaticamente no checkout, mas o usuário pode optar por não usá-lo naquela compra.
- As avaliações são públicas (qualquer visitante lê), mas somente usuários logados podem avaliar.
- Cada usuário avalia cada produto uma única vez; avaliar de novo edita a avaliação anterior.
- A nota deve estar entre 1 e 5 e o comentário é opcional (até 500 caracteres).
- Cada usuário só pode editar ou excluir a própria avaliação.
- Nas avaliações públicas o sobrenome aparece abreviado (ex.: "Maria S.").
- Os valores do pedido são sempre calculados no servidor, a partir dos preços do banco.
- O item do pedido guarda o nome e o preço da hora da compra, para o histórico não mudar se o produto for alterado.
- Ao finalizar o pedido, o carrinho do usuário é esvaziado.
- Um usuário que já fez pedidos, ou um produto que já foi vendido, não pode ser excluído (preserva o histórico).

---

## 2. DER — Diagrama Entidade-Relacionamento

> O diagrama abaixo é renderizado automaticamente pelo GitHub.

```mermaid
erDiagram
    USUARIOS ||--o{ FAVORITOS : "salva"
    PRODUTOS ||--o{ FAVORITOS : "e salvo em"
    USUARIOS ||--o{ CARRINHO : "possui"
    PRODUTOS ||--o{ CARRINHO : "esta em"
    USUARIOS ||--o{ PEDIDOS : "realiza"
    PEDIDOS ||--|{ PEDIDO_ITENS : "contem"
    PRODUTOS ||--o{ PEDIDO_ITENS : "e vendido em"
    USUARIOS ||--o{ CUPONS : "recebe"
    PEDIDOS |o--o| CUPONS : "usa"
    USUARIOS ||--o{ AVALIACOES : "escreve"
    PRODUTOS ||--o{ AVALIACOES : "recebe"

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

    CARRINHO {
        int usuario_id PK, FK
        int produto_id PK, FK
        varchar tamanho PK
        int quantidade
    }

    PEDIDOS {
        int id PK
        int usuario_id FK
        decimal subtotal
        decimal frete
        decimal desconto
        decimal total
        varchar cupom
        varchar forma_pagamento
        char cep
        varchar rua
        varchar numero
        varchar complemento
        varchar bairro
        varchar cidade
        char estado
        varchar status
        timestamp criado_em
    }

    PEDIDO_ITENS {
        int id PK
        int pedido_id FK
        int produto_id FK
        varchar nome_produto
        varchar tamanho
        int quantidade
        decimal preco_unitario
    }

    CUPONS {
        int id PK
        int usuario_id FK
        varchar codigo
        decimal percentual
        tinyint usado
        timestamp criado_em
        datetime usado_em
        int pedido_id FK
    }

    AVALIACOES {
        int id PK
        int usuario_id FK
        int produto_id FK
        tinyint nota
        varchar comentario
        timestamp avaliado_em
    }
```

**Legenda:** `PK` = chave primária · `FK` = chave estrangeira · `UK` = valor único

### Modelo lógico (resumo)

```
usuarios     (id, nome, email, senha, criado_em)
produtos     (id, nome, categoria, preco, emoji)
favoritos    (usuario_id, produto_id)
carrinho     (usuario_id, produto_id, tamanho, quantidade)
pedidos      (id, usuario_id, subtotal, frete, desconto, total, cupom, forma_pagamento,
              cep, rua, numero, complemento, bairro, cidade, estado, status, criado_em)
pedido_itens (id, pedido_id, produto_id, nome_produto, tamanho, quantidade, preco_unitario)
cupons       (id, usuario_id, codigo, percentual, usado, criado_em, usado_em, pedido_id)
avaliacoes   (id, usuario_id, produto_id, nota, comentario, avaliado_em)
```

---

## 3. DDL — Linguagem de Definição de Dados

```sql
CREATE DATABASE IF NOT EXISTS fio_e_trama
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE fio_e_trama;

-- Usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nome      VARCHAR(100) NOT NULL,
    email     VARCHAR(150) NOT NULL UNIQUE,
    senha     VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Produtos
CREATE TABLE IF NOT EXISTS produtos (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nome      VARCHAR(100) NOT NULL,
    categoria VARCHAR(50)  NOT NULL,
    preco     DECIMAL(10,2) NOT NULL,
    emoji     VARCHAR(10)  NOT NULL
);

-- Favoritos (N:N entre usuários e produtos)
CREATE TABLE IF NOT EXISTS favoritos (
    usuario_id INT NOT NULL,
    produto_id INT NOT NULL,
    PRIMARY KEY (usuario_id, produto_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);

-- Carrinho (um item por usuário + produto + tamanho)
CREATE TABLE IF NOT EXISTS carrinho (
    usuario_id INT NOT NULL,
    produto_id INT NOT NULL,
    tamanho    VARCHAR(10) NOT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    PRIMARY KEY (usuario_id, produto_id, tamanho),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);

-- Pedidos finalizados no checkout
CREATE TABLE IF NOT EXISTS pedidos (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    frete           DECIMAL(10,2) NOT NULL DEFAULT 0,
    desconto        DECIMAL(10,2) NOT NULL DEFAULT 0,
    total           DECIMAL(10,2) NOT NULL,
    cupom           VARCHAR(30) NULL,
    forma_pagamento VARCHAR(20) NOT NULL,
    cep             CHAR(8) NOT NULL,
    rua             VARCHAR(150) NOT NULL,
    numero          VARCHAR(10) NOT NULL,
    complemento     VARCHAR(80) NULL,
    bairro          VARCHAR(80) NOT NULL,
    cidade          VARCHAR(80) NOT NULL,
    estado          CHAR(2) NOT NULL,
    status          VARCHAR(20) NOT NULL DEFAULT 'Confirmado',
    criado_em       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Itens de cada pedido (guarda nome e preço da hora da compra)
CREATE TABLE IF NOT EXISTS pedido_itens (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id      INT NOT NULL,
    produto_id     INT NOT NULL,
    nome_produto   VARCHAR(100) NOT NULL,
    tamanho        VARCHAR(10) NOT NULL,
    quantidade     INT NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- Cupons de desconto (uso único)
CREATE TABLE IF NOT EXISTS cupons (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    codigo     VARCHAR(30) NOT NULL,
    percentual DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    usado      TINYINT(1) NOT NULL DEFAULT 0,
    criado_em  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usado_em   DATETIME NULL,
    pedido_id  INT NULL,
    UNIQUE KEY (usuario_id, codigo),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE SET NULL
);

-- Avaliações dos produtos (uma por usuário e produto)
CREATE TABLE IF NOT EXISTS avaliacoes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    produto_id  INT NOT NULL,
    nota        TINYINT NOT NULL,
    comentario  VARCHAR(500) NULL,
    avaliado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (usuario_id, produto_id),
    CONSTRAINT chk_nota CHECK (nota BETWEEN 1 AND 5),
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

**Cadastro e login** (`cadastro.php` e `login.php`)

```sql
SELECT id FROM usuarios WHERE email = ?;
-- O cadastro roda dentro de uma transação: cria o usuário e o cupom de boas-vindas juntos
START TRANSACTION;
INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?);  -- senha já criptografada pelo PHP
INSERT INTO cupons (usuario_id, codigo, percentual) VALUES (?, 'BEMVINDO10', 10.00);
COMMIT;

SELECT * FROM usuarios WHERE email = ?;                      -- a senha é conferida com password_verify
```

**Catálogo e produto** (`index.php` e `produto.php`)

```sql
SELECT DISTINCT categoria FROM produtos ORDER BY categoria;
SELECT * FROM produtos;
SELECT * FROM produtos WHERE categoria = ?;
SELECT * FROM produtos WHERE id = ?;
SELECT produto_id FROM favoritos WHERE usuario_id = ?;
```

**Favoritos** (`favoritar.php` e `favoritos.php`)

```sql
SELECT 1 FROM favoritos WHERE usuario_id = ? AND produto_id = ?;

INSERT INTO favoritos (usuario_id, produto_id)
SELECT ?, id FROM produtos WHERE id = ?;

DELETE FROM favoritos WHERE usuario_id = ? AND produto_id = ?;

SELECT p.*
FROM produtos p
JOIN favoritos f ON f.produto_id = p.id
WHERE f.usuario_id = ?;
```

**Carrinho** (`carrinho_acao.php` e `carrinho.php`)

```sql
-- Adiciona ao carrinho; se já existir o mesmo produto e tamanho, soma a quantidade (máximo 10)
INSERT INTO carrinho (usuario_id, produto_id, tamanho, quantidade)
VALUES (?, ?, ?, ?)
ON DUPLICATE KEY UPDATE quantidade = LEAST(quantidade + VALUES(quantidade), 10);

-- Altera a quantidade
UPDATE carrinho SET quantidade = ?
WHERE usuario_id = ? AND produto_id = ? AND tamanho = ?;

-- Remove um item
DELETE FROM carrinho WHERE usuario_id = ? AND produto_id = ? AND tamanho = ?;

-- Lista os itens do carrinho com os dados do produto (JOIN)
SELECT p.id, p.nome, p.categoria, p.preco, p.emoji, c.tamanho, c.quantidade
FROM carrinho c
JOIN produtos p ON p.id = c.produto_id
WHERE c.usuario_id = ?
ORDER BY p.nome, c.tamanho;

-- Quantidade total (contador do menu)
SELECT COALESCE(SUM(quantidade), 0) FROM carrinho WHERE usuario_id = ?;
```

**Checkout** (`checkout.php`) — executado dentro de uma **transação**

```sql
-- Busca o cupom ainda não usado do usuário (aplicado automaticamente)
SELECT * FROM cupons WHERE usuario_id = ? AND usado = 0 ORDER BY id LIMIT 1;

START TRANSACTION;

INSERT INTO pedidos (usuario_id, subtotal, frete, desconto, total, cupom, forma_pagamento,
                     cep, rua, numero, complemento, bairro, cidade, estado)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);

INSERT INTO pedido_itens (pedido_id, produto_id, nome_produto, tamanho, quantidade, preco_unitario)
VALUES (?, ?, ?, ?, ?, ?);     -- um INSERT para cada item do carrinho

-- "Queima" o cupom: só atualiza se ele ainda não foi usado (uso único)
UPDATE cupons SET usado = 1, usado_em = NOW(), pedido_id = ?
WHERE id = ? AND usuario_id = ? AND usado = 0;

DELETE FROM carrinho WHERE usuario_id = ?;

COMMIT;                        -- se algo falhar: ROLLBACK
```

**Pedidos** (`pedido.php` e `pedidos.php`)

```sql
SELECT * FROM pedidos WHERE id = ? AND usuario_id = ?;
SELECT * FROM pedido_itens WHERE pedido_id = ?;

SELECT p.*, (SELECT SUM(quantidade) FROM pedido_itens WHERE pedido_id = p.id) AS qtd_itens
FROM pedidos p
WHERE p.usuario_id = ?
ORDER BY p.criado_em DESC, p.id DESC;
```

**Avaliações** (`produto.php`, `avaliar.php`, `perfil.php` e cards do catálogo)

```sql
-- Avaliações de um produto, com o nome do autor (JOIN)
SELECT a.*, u.nome
FROM avaliacoes a
JOIN usuarios u ON u.id = a.usuario_id
WHERE a.produto_id = ?
ORDER BY a.avaliado_em DESC;

-- Publica a avaliação; se o usuário já avaliou esse produto, atualiza
INSERT INTO avaliacoes (usuario_id, produto_id, nota, comentario)
VALUES (?, ?, ?, ?)
ON DUPLICATE KEY UPDATE nota = VALUES(nota), comentario = VALUES(comentario), avaliado_em = NOW();

-- Exclui somente a avaliação do próprio usuário
DELETE FROM avaliacoes WHERE usuario_id = ? AND produto_id = ?;

-- Média e total de avaliações por produto (estrelas dos cards)
SELECT produto_id, AVG(nota) AS media, COUNT(*) AS total
FROM avaliacoes
GROUP BY produto_id;

-- Avaliações feitas pelo usuário (página Minha conta)
SELECT a.nota, a.comentario, a.avaliado_em, p.id, p.nome
FROM avaliacoes a
JOIN produtos p ON p.id = a.produto_id
WHERE a.usuario_id = ?
ORDER BY a.avaliado_em DESC;
```

**Perfil** (`perfil.php`)

```sql
-- E-mail já usado por outra conta?
SELECT id FROM usuarios WHERE email = ? AND id <> ?;

-- Atualiza nome e e-mail
UPDATE usuarios SET nome = ?, email = ? WHERE id = ?;

-- Troca de senha (a senha atual é conferida no PHP com password_verify)
SELECT senha FROM usuarios WHERE id = ?;
UPDATE usuarios SET senha = ? WHERE id = ?;   -- novo hash gerado com password_hash

-- Resumo da conta
SELECT COUNT(*) AS qtd, COALESCE(SUM(total), 0) AS gasto FROM pedidos WHERE usuario_id = ?;
SELECT COUNT(*) FROM favoritos WHERE usuario_id = ?;
```

### 4.3 Exemplos de UPDATE e DELETE

```sql
-- Alterar o preço de um produto (pedidos antigos mantêm o preço da época)
UPDATE produtos SET preco = 169.90 WHERE id = 5;

-- Atualizar o status de um pedido
UPDATE pedidos SET status = 'Enviado' WHERE id = 1;

-- Remover um produto que nunca foi vendido (favoritos e carrinhos dele saem junto, por ON DELETE CASCADE)
DELETE FROM produtos WHERE id = 12;
```

### 4.4 Consultas de apoio

```sql
-- Faturamento total e ticket médio
SELECT COUNT(*) AS pedidos, SUM(total) AS faturamento, AVG(total) AS ticket_medio
FROM pedidos;

-- Produtos mais vendidos
SELECT produto_id, nome_produto, SUM(quantidade) AS total_vendido
FROM pedido_itens
GROUP BY produto_id, nome_produto
ORDER BY total_vendido DESC;

-- Total gasto por cliente
SELECT u.nome, COUNT(p.id) AS pedidos, COALESCE(SUM(p.total), 0) AS total_gasto
FROM usuarios u
LEFT JOIN pedidos p ON p.usuario_id = u.id
GROUP BY u.id, u.nome
ORDER BY total_gasto DESC;

-- Melhores produtos avaliados (mínimo de 1 avaliação)
SELECT p.nome, ROUND(AVG(a.nota), 1) AS media, COUNT(*) AS avaliacoes
FROM avaliacoes a
JOIN produtos p ON p.id = a.produto_id
GROUP BY p.id, p.nome
ORDER BY media DESC, avaliacoes DESC;

-- Cupons já usados e ainda disponíveis
SELECT usado, COUNT(*) AS total FROM cupons GROUP BY usado;

-- Quantos favoritos cada produto tem
SELECT p.nome, COUNT(f.usuario_id) AS total_favoritos
FROM produtos p
LEFT JOIN favoritos f ON f.produto_id = p.id
GROUP BY p.id, p.nome
ORDER BY total_favoritos DESC;
```

---

## Observações de segurança

- As senhas são gravadas com `password_hash()` (bcrypt) e nunca em texto puro.
- Todas as consultas usam **prepared statements** (PDO), o que evita SQL Injection.
- Toda saída de dados na tela usa `htmlspecialchars()`, o que evita XSS.
- Páginas restritas (favoritos, carrinho, checkout e pedidos) exigem login, e cada usuário só vê os próprios pedidos.
- Preços, desconto, frete e total são calculados no servidor; o navegador não envia valores de dinheiro.
- O cupom é de **uso único**: é marcado como usado na mesma transação do pedido (`UPDATE ... WHERE usado = 0`), o que impede usá-lo duas vezes, mesmo com duas abas abertas.
- Os comentários das avaliações são texto livre e sempre exibidos com `htmlspecialchars()`; editar ou excluir uma avaliação filtra pelo `usuario_id` da sessão, então ninguém altera a avaliação de outra pessoa.
- A troca de senha exige a senha atual.
- A finalização do pedido usa **transação**: ou grava tudo (pedido, itens e limpeza do carrinho), ou não grava nada.
- O pagamento é **simulado**: nenhum dado de cartão é coletado ou armazenado.

## Autor

Projeto desenvolvido para o curso do **SENAI** — _seu nome aqui_.
