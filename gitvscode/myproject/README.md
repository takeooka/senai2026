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
  * *Atributos:* `id_usuario` (identificador), `nome`, `email`, `senha`.
* **PRODUTOS:** Representa os itens disponíveis no catálogo/estoque.
  * *Atributos:* `id_produto` (identificador), `nome_produto`, `marca`, `qtd`, `cor`, `preco`.
* **FINANÇAS** *(módulo futuro)*: Entidade reservada para consolidação financeira do sistema, sem vínculo direto com as compras nesta versão inicial.
  * *Atributos:* `id_financas` (identificador), `valor_bruto`, `valor_liquido`, `valor_mensal`.

#### Relacionamentos e Cardinalidade
* **USUÁRIO — [COMPRA] — PRODUTOS:**
  * Um **usuário** pode realizar **várias compras** `(1:N)`, e cada compra pertence a um único usuário.
  * Um **produto** pode estar vinculado a **várias compras** `(1:N)`, e cada registro de compra referencia um produto.
  * *Atributos do relacionamento Compra:* `id_compra` (identificador), `qtd_compra`, `data_compra`.

---

### 2. DER — Diagrama Entidade-Relacionamento

> *(Opcional: salve a imagem do diagrama Peter Chen como `docs/der.png` para exibi-la aqui)*
> ![Diagrama Entidade-Relacionamento](./docs/der.png)

---

### 3. Modelo Lógico / Relacional (Renderizado no GitHub)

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
        VARCHAR nome_produto
        VARCHAR marca
        INT qtd
        INT cor
        DECIMAL preco
    }

    compra {
        INT id_compra PK
        INT id_usuario FK
        INT id_produto FK
        INT qtd_compra
        DATE data_compra
    }

    financas {
        INT id_financas PK
        DECIMAL valor_bruto
        DECIMAL valor_liquido
        DECIMAL valor_mensal
    }
```
DER:

<img width="542" height="352" alt="Captura de tela 2026-12-02 153011" src="https://github.com/user-attachments/assets/fb685275-d226-4495-9475-fd98d9a917a3" />

---

Prototipagem:

---

<img width="499" height="281" alt="Captura de tela 2026-12-02 143205" src="https://github.com/user-attachments/assets/c3c95359-2a11-4667-953e-80f3caa7c9bc" />

---
<img width="499" height="281" alt="Captura de tela 2026-11-25 140923" src="https://github.com/user-attachments/assets/6d481eb9-2526-4e4f-96ea-b2d63995cde5" />

