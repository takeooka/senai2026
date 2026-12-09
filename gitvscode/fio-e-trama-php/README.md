<img width="3919" height="3060" alt="DER_Chen_fio_e_trama" src="https://github.com/user-attachments/assets/ab7a577c-2607-4790-b442-a54612ca686f" /># Noiré — Loja de Moda By Azura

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
- Login e logout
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
- MySQL
- HTML5 e CSS3
- XAMPP (Apache + MySQL)

## Como executar

1. Abra o **XAMPP Control Panel** e inicie o **Apache** e o **MySQL**.
2. Copie a pasta do projeto para `C:\xampp\htdocs\`.
3. Acesse `http://localhost/phpmyadmin`, vá na aba **Importar**, escolha o arquivo `banco.sql` e clique em **Importar**.
4. Abra no navegador: `http://localhost/fio-e-trama-php/`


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

![U<?xml version="1.0" encoding="UTF-8" standalone="no"?>
<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN"
 "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">
<!-- Generated by graphviz version 2.43.0 (0)
 -->
<!-- Title: G Pages: 1 -->
<svg width="2939pt" height="2295pt"
 viewBox="0.00 0.00 2938.50 2294.50" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:c2pa="http://c2pa.org/manifest">
<g id="graph0" class="graph" transform="scale(1 1) rotate(0) translate(4 2290.5)">
<title>G</title>
<polygon fill="white" stroke="transparent" points="-4,4 -4,-2290.5 2934.5,-2290.5 2934.5,4 -4,4"/>
<text text-anchor="start" x="1197.75" y="-2265.9" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="22.00">DER (notação de Chen) &#45; Banco fio_e_trama</text>
<!-- USUARIOS&#45;&#45;Favorita -->
<g id="edge43" class="edge">
<title>USUARIOS&#45;&#45;Favorita</title>
<path fill="none" stroke="#333333" d="M1403.29,-1733.22C1506.84,-1812.88 1886.32,-2104.78 1996.7,-2189.69"/>
</g>
<!-- USUARIOS&#45;&#45;Adiciona -->
<g id="edge45" class="edge">
<title>USUARIOS&#45;&#45;Adiciona</title>
<path fill="none" stroke="#333333" d="M1434.68,-1713C1554.46,-1713 1829.66,-1713 1958.33,-1713"/>
</g>
<!-- USUARIOS&#45;&#45;Avalia -->
<g id="edge47" class="edge">
<title>USUARIOS&#45;&#45;Avalia</title>
<path fill="none" stroke="#333333" d="M1403.29,-1692.78C1506.84,-1613.12 1886.32,-1321.22 1996.7,-1236.31"/>
</g>
<!-- USUARIOS&#45;&#45;Realiza -->
<g id="edge49" class="edge">
<title>USUARIOS&#45;&#45;Realiza</title>
<path fill="none" stroke="#333333" d="M1377,-1692.77C1377,-1612.44 1377,-1314.96 1377,-1204.58"/>
</g>
<!-- USUARIOS&#45;&#45;Possui -->
<g id="edge53" class="edge">
<title>USUARIOS&#45;&#45;Possui</title>
<path fill="none" stroke="#333333" d="M1332.92,-1692.96C1228.28,-1645.4 966.22,-1526.28 866.43,-1480.92"/>
</g>
<!-- a_USUARIOS_id&#45;&#45;USUARIOS -->
<g id="edge1" class="edge">
<title>a_USUARIOS_id&#45;&#45;USUARIOS</title>
<path fill="none" stroke="#333333" d="M1414.31,-1924.75C1407.31,-1884.99 1388.47,-1778.11 1380.57,-1733.26"/>
</g>
<!-- a_USUARIOS_nome&#45;&#45;USUARIOS -->
<g id="edge2" class="edge">
<title>a_USUARIOS_nome&#45;&#45;USUARIOS</title>
<path fill="none" stroke="#333333" d="M1317.4,-1918.81C1328.64,-1880 1358.42,-1777.16 1371.12,-1733.29"/>
</g>
<!-- a_USUARIOS_email&#45;&#45;USUARIOS -->
<g id="edge3" class="edge">
<title>a_USUARIOS_email&#45;&#45;USUARIOS</title>
<path fill="none" stroke="#333333" d="M1234.68,-1869.09C1262.09,-1839.03 1326.9,-1767.95 1358.73,-1733.04"/>
</g>
<!-- a_USUARIOS_senha&#45;&#45;USUARIOS -->
<g id="edge4" class="edge">
<title>a_USUARIOS_senha&#45;&#45;USUARIOS</title>
<path fill="none" stroke="#333333" d="M1187.13,-1786.64C1220.47,-1773.71 1281.47,-1750.05 1325.34,-1733.04"/>
</g>
<!-- a_USUARIOS_criado_em&#45;&#45;USUARIOS -->
<g id="edge5" class="edge">
<title>a_USUARIOS_criado_em&#45;&#45;USUARIOS</title>
<path fill="none" stroke="#333333" d="M1189.74,-1696.65C1225.99,-1699.81 1278.85,-1704.43 1319.18,-1707.95"/>
</g>
<!-- a_PRODUTOS_id&#45;&#45;PRODUTOS -->
<g id="edge6" class="edge">
<title>a_PRODUTOS_id&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2783.54,-1528.63C2763.26,-1563.73 2711.82,-1652.74 2688.64,-1692.86"/>
</g>
<!-- a_PRODUTOS_nome&#45;&#45;PRODUTOS -->
<g id="edge7" class="edge">
<title>a_PRODUTOS_nome&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2872.66,-1664.74C2838.46,-1673.18 2779.03,-1687.84 2734.61,-1698.79"/>
</g>
<!-- a_PRODUTOS_categoria&#45;&#45;PRODUTOS -->
<g id="edge8" class="edge">
<title>a_PRODUTOS_categoria&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2850.24,-1823.73C2816.22,-1801.99 2748.42,-1758.65 2708.47,-1733.11"/>
</g>
<!-- a_PRODUTOS_preco&#45;&#45;PRODUTOS -->
<g id="edge9" class="edge">
<title>a_PRODUTOS_preco&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2718.98,-1923.82C2711.1,-1884.23 2689.91,-1777.83 2681.02,-1733.17"/>
</g>
<!-- a_PRODUTOS_emoji&#45;&#45;PRODUTOS -->
<g id="edge10" class="edge">
<title>a_PRODUTOS_emoji&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2555.14,-1886.56C2578.5,-1853.29 2636.17,-1771.15 2662.93,-1733.03"/>
</g>
<!-- PEDIDOS&#45;&#45;Contém -->
<g id="edge51" class="edge">
<title>PEDIDOS&#45;&#45;Contém</title>
<path fill="none" stroke="#333333" d="M1434.72,-627.43C1614.4,-672.35 2161.69,-809.17 2328.33,-850.83"/>
</g>
<!-- a_PEDIDOS_id&#45;&#45;PEDIDOS -->
<g id="edge11" class="edge">
<title>a_PEDIDOS_id&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M896.09,-510.96C976.75,-528.07 1210.23,-577.61 1319.43,-600.78"/>
</g>
<!-- a_PEDIDOS_subtotal&#45;&#45;PEDIDOS -->
<g id="edge12" class="edge">
<title>a_PEDIDOS_subtotal&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M848.77,-395.05C936.36,-431.18 1215.25,-546.26 1328.5,-592.99"/>
</g>
<!-- a_PEDIDOS_frete&#45;&#45;PEDIDOS -->
<g id="edge13" class="edge">
<title>a_PEDIDOS_frete&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M958.5,-342.94C1026.16,-386.6 1260.68,-537.94 1345.81,-592.88"/>
</g>
<!-- a_PEDIDOS_desconto&#45;&#45;PEDIDOS -->
<g id="edge14" class="edge">
<title>a_PEDIDOS_desconto&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M954.79,-215.91C1019.65,-276.91 1279.06,-520.89 1355.63,-592.9"/>
</g>
<!-- a_PEDIDOS_total&#45;&#45;PEDIDOS -->
<g id="edge15" class="edge">
<title>a_PEDIDOS_total&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1078.64,-208.42C1124.85,-271.09 1308.31,-519.86 1362.1,-592.8"/>
</g>
<!-- a_PEDIDOS_cupom&#45;&#45;PEDIDOS -->
<g id="edge16" class="edge">
<title>a_PEDIDOS_cupom&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1121.17,-88.7C1157.89,-163.95 1324.76,-505.94 1367.17,-592.86"/>
</g>
<!-- a_PEDIDOS_forma_pagamento&#45;&#45;PEDIDOS -->
<g id="edge17" class="edge">
<title>a_PEDIDOS_forma_pagamento&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1241.19,-126.99C1261.34,-199.12 1348.29,-510.27 1371.36,-592.83"/>
</g>
<!-- a_PEDIDOS_cep&#45;&#45;PEDIDOS -->
<g id="edge18" class="edge">
<title>a_PEDIDOS_cep&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1324.36,-30.08C1331.72,-111.59 1366.73,-499.27 1375.17,-592.71"/>
</g>
<!-- a_PEDIDOS_rua&#45;&#45;PEDIDOS -->
<g id="edge19" class="edge">
<title>a_PEDIDOS_rua&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1422.62,-110.22C1415.88,-184.5 1386.46,-508.76 1378.82,-592.96"/>
</g>
<!-- a_PEDIDOS_numero&#45;&#45;PEDIDOS -->
<g id="edge20" class="edge">
<title>a_PEDIDOS_numero&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1533.78,-50.16C1511.52,-130.05 1407.96,-501.86 1382.61,-592.86"/>
</g>
<!-- a_PEDIDOS_complemento&#45;&#45;PEDIDOS -->
<g id="edge21" class="edge">
<title>a_PEDIDOS_complemento&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1597.67,-161.01C1564.13,-229.7 1425.27,-514.14 1386.87,-592.77"/>
</g>
<!-- a_PEDIDOS_bairro&#45;&#45;PEDIDOS -->
<g id="edge22" class="edge">
<title>a_PEDIDOS_bairro&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1722.35,-144.46C1671.27,-213.75 1451.49,-511.94 1391.93,-592.74"/>
</g>
<!-- a_PEDIDOS_cidade&#45;&#45;PEDIDOS -->
<g id="edge23" class="edge">
<title>a_PEDIDOS_cidade&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1741.61,-270.52C1683.73,-324.88 1467.83,-527.68 1398.55,-592.76"/>
</g>
<!-- a_PEDIDOS_estado&#45;&#45;PEDIDOS -->
<g id="edge24" class="edge">
<title>a_PEDIDOS_estado&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1861.86,-300.34C1785.62,-349.51 1503.14,-531.66 1408.29,-592.82"/>
</g>
<!-- a_PEDIDOS_status&#45;&#45;PEDIDOS -->
<g id="edge25" class="edge">
<title>a_PEDIDOS_status&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1833.49,-425.09C1757.87,-456.22 1527.23,-551.16 1425.77,-592.92"/>
</g>
<!-- a_PEDIDOS_criado_em&#45;&#45;PEDIDOS -->
<g id="edge26" class="edge">
<title>a_PEDIDOS_criado_em&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1927.28,-495.82C1828.14,-516.93 1554.45,-575.21 1434.54,-600.75"/>
</g>
<!-- CUPONS&#45;&#45;Aplicado em -->
<g id="edge55" class="edge">
<title>CUPONS&#45;&#45;Aplicado em</title>
<path fill="none" stroke="#333333" d="M313.94,-1192.85C414.38,-1138.07 691.54,-986.89 790.94,-932.67"/>
</g>
<!-- a_CUPONS_id&#45;&#45;CUPONS -->
<g id="edge27" class="edge">
<title>a_CUPONS_id&#45;&#45;CUPONS</title>
<path fill="none" stroke="#333333" d="M237.69,-1433.88C244.99,-1392.88 265.15,-1279.58 273.41,-1233.2"/>
</g>
<!-- a_CUPONS_codigo&#45;&#45;CUPONS -->
<g id="edge28" class="edge">
<title>a_CUPONS_codigo&#45;&#45;CUPONS</title>
<path fill="none" stroke="#333333" d="M128.63,-1377.03C157.02,-1345.64 225.96,-1269.43 258.9,-1233.01"/>
</g>
<!-- a_CUPONS_percentual&#45;&#45;CUPONS -->
<g id="edge29" class="edge">
<title>a_CUPONS_percentual&#45;&#45;CUPONS</title>
<path fill="none" stroke="#333333" d="M80.83,-1269.05C117.51,-1258.57 175.86,-1241.9 219.41,-1229.46"/>
</g>
<!-- a_CUPONS_usado&#45;&#45;CUPONS -->
<g id="edge30" class="edge">
<title>a_CUPONS_usado&#45;&#45;CUPONS</title>
<path fill="none" stroke="#333333" d="M72.5,-1154.57C108.05,-1164.73 172.15,-1183.04 219.14,-1196.47"/>
</g>
<!-- a_CUPONS_criado_em&#45;&#45;CUPONS -->
<g id="edge31" class="edge">
<title>a_CUPONS_criado_em&#45;&#45;CUPONS</title>
<path fill="none" stroke="#333333" d="M129.18,-1049.57C157.86,-1081.28 226.03,-1156.65 258.8,-1192.88"/>
</g>
<!-- a_CUPONS_usado_em&#45;&#45;CUPONS -->
<g id="edge32" class="edge">
<title>a_CUPONS_usado_em&#45;&#45;CUPONS</title>
<path fill="none" stroke="#333333" d="M237.69,-992.12C244.99,-1033.12 265.15,-1146.42 273.41,-1192.8"/>
</g>
<!-- Favorita&#45;&#45;PRODUTOS -->
<g id="edge44" class="edge">
<title>Favorita&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2057.48,-2189.55C2168.17,-2104.41 2547.79,-1812.39 2650.95,-1733.04"/>
</g>
<!-- Adiciona&#45;&#45;PRODUTOS -->
<g id="edge46" class="edge">
<title>Adiciona&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2095.64,-1713C2224.22,-1713 2499.17,-1713 2619.08,-1713"/>
</g>
<!-- a_Adiciona_tamanho&#45;&#45;Adiciona -->
<g id="edge33" class="edge">
<title>a_Adiciona_tamanho&#45;&#45;Adiciona</title>
<path fill="none" stroke="#333333" d="M2103.54,-1845.37C2089.93,-1821.84 2062.9,-1775.08 2044.88,-1743.92"/>
</g>
<!-- a_Adiciona_quantidade&#45;&#45;Adiciona -->
<g id="edge34" class="edge">
<title>a_Adiciona_quantidade&#45;&#45;Adiciona</title>
<path fill="none" stroke="#333333" d="M2103.38,-1580.9C2089.71,-1604.55 2062.75,-1651.17 2044.8,-1682.21"/>
</g>
<!-- Avalia&#45;&#45;PRODUTOS -->
<g id="edge48" class="edge">
<title>Avalia&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2057.48,-1236.45C2168.17,-1321.59 2547.79,-1613.61 2650.95,-1692.96"/>
</g>
<!-- a_Avalia_nota&#45;&#45;Avalia -->
<g id="edge35" class="edge">
<title>a_Avalia_nota&#45;&#45;Avalia</title>
<path fill="none" stroke="#333333" d="M1928.06,-1071.4C1945.82,-1096.82 1983.06,-1150.12 2006.45,-1183.59"/>
</g>
<!-- a_Avalia_comentario&#45;&#45;Avalia -->
<g id="edge36" class="edge">
<title>a_Avalia_comentario&#45;&#45;Avalia</title>
<path fill="none" stroke="#333333" d="M2027,-1038.23C2027,-1066.76 2027,-1129.17 2027,-1171.15"/>
</g>
<!-- a_Avalia_avaliado_em&#45;&#45;Avalia -->
<g id="edge37" class="edge">
<title>a_Avalia_avaliado_em&#45;&#45;Avalia</title>
<path fill="none" stroke="#333333" d="M2125.75,-1071.68C2107.89,-1097.24 2070.76,-1150.38 2047.46,-1183.71"/>
</g>
<!-- Contém&#45;&#45;PRODUTOS -->
<g id="edge52" class="edge">
<title>Contém&#45;&#45;PRODUTOS</title>
<path fill="none" stroke="#333333" d="M2389.13,-897.37C2439.39,-1039.78 2630.49,-1581.21 2669.87,-1692.81"/>
</g>
<!-- a_Contem_id&#45;&#45;Contém -->
<g id="edge38" class="edge">
<title>a_Contem_id&#45;&#45;Contém</title>
<path fill="none" stroke="#333333" d="M2314.45,-690.07C2325.26,-719.95 2349.66,-787.41 2364.59,-828.68"/>
</g>
<!-- a_Contem_nome_produto&#45;&#45;Contém -->
<g id="edge39" class="edge">
<title>a_Contem_nome_produto&#45;&#45;Contém</title>
<path fill="none" stroke="#333333" d="M2421.23,-684.22C2413.7,-714.68 2396.58,-783.87 2385.98,-826.69"/>
</g>
<!-- a_Contem_tamanho&#45;&#45;Contém -->
<g id="edge40" class="edge">
<title>a_Contem_tamanho&#45;&#45;Contém</title>
<path fill="none" stroke="#333333" d="M2509.1,-741.69C2484.57,-764.21 2435.35,-809.42 2404.4,-837.84"/>
</g>
<!-- a_Contem_quantidade&#45;&#45;Contém -->
<g id="edge41" class="edge">
<title>a_Contem_quantidade&#45;&#45;Contém</title>
<path fill="none" stroke="#333333" d="M2533.01,-839.36C2503.61,-843.82 2464.03,-849.81 2432.1,-854.65"/>
</g>
<!-- a_Contem_preco_unitario&#45;&#45;Contém -->
<g id="edge42" class="edge">
<title>a_Contem_preco_unitario&#45;&#45;Contém</title>
<path fill="none" stroke="#333333" d="M2529.72,-934.72C2499.1,-920.34 2450.05,-897.31 2415.83,-881.23"/>
</g>
<!-- Realiza&#45;&#45;PEDIDOS -->
<g id="edge50" class="edge">
<title>Realiza&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M1377,-1121.21C1377,-1010.66 1377,-713.51 1377,-633.23"/>
</g>
<!-- Possui&#45;&#45;CUPONS -->
<g id="edge54" class="edge">
<title>Possui&#45;&#45;CUPONS</title>
<path fill="none" stroke="#333333" d="M787.45,-1445.02C687.57,-1399.62 425.72,-1280.6 321.1,-1233.05"/>
</g>
<!-- Aplicado em&#45;&#45;PEDIDOS -->
<g id="edge56" class="edge">
<title>Aplicado em&#45;&#45;PEDIDOS</title>
<path fill="none" stroke="#333333" d="M863.09,-893.32C962.5,-839.09 1239.63,-687.93 1340.06,-633.15"/>
</g>
<!-- USUARIOS -->
<g id="node1" class="node">
<title>USUARIOS</title>
<polygon fill="#d0d0d0" stroke="#333333" stroke-width="1.8" points="1434.5,-1733 1319.5,-1733 1319.5,-1693 1434.5,-1693 1434.5,-1733"/>
<text text-anchor="start" x="1339.5" y="-1710.6" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="13.00">USUARIOS</text>
</g>
<!-- a_USUARIOS_id -->
<g id="node2" class="node">
<title>a_USUARIOS_id</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1417" cy="-1940" rx="30.5" ry="15"/>
<text text-anchor="start" x="1412" y="-1938.2" font-family="Helvetica,sans-Serif" text-decoration="underline" font-size="11.00">id</text>
</g>
<!-- a_USUARIOS_nome -->
<g id="node3" class="node">
<title>a_USUARIOS_nome</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1313" cy="-1934" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1313" y="-1931.2" font-family="Helvetica,sans-Serif" font-size="11.00">nome</text>
</g>
<!-- a_USUARIOS_email -->
<g id="node4" class="node">
<title>a_USUARIOS_email</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1222" cy="-1883" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1222" y="-1880.2" font-family="Helvetica,sans-Serif" font-size="11.00">email</text>
</g>
<!-- a_USUARIOS_senha -->
<g id="node5" class="node">
<title>a_USUARIOS_senha</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1163" cy="-1796" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1163" y="-1793.2" font-family="Helvetica,sans-Serif" font-size="11.00">senha</text>
</g>
<!-- a_USUARIOS_criado_em -->
<g id="node6" class="node">
<title>a_USUARIOS_criado_em</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1148" cy="-1693" rx="43" ry="15"/>
<text text-anchor="middle" x="1148" y="-1690.2" font-family="Helvetica,sans-Serif" font-size="11.00">criado_em</text>
</g>
<!-- PRODUTOS -->
<g id="node7" class="node">
<title>PRODUTOS</title>
<polygon fill="#d0d0d0" stroke="#333333" stroke-width="1.8" points="2734.5,-1733 2619.5,-1733 2619.5,-1693 2734.5,-1693 2734.5,-1733"/>
<text text-anchor="start" x="2636" y="-1710.6" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="13.00">PRODUTOS</text>
</g>
<!-- a_PRODUTOS_id -->
<g id="node8" class="node">
<title>a_PRODUTOS_id</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2792" cy="-1514" rx="30.5" ry="15"/>
<text text-anchor="start" x="2787" y="-1512.2" font-family="Helvetica,sans-Serif" text-decoration="underline" font-size="11.00">id</text>
</g>
<!-- a_PRODUTOS_nome -->
<g id="node9" class="node">
<title>a_PRODUTOS_nome</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2900" cy="-1658" rx="30.5" ry="15"/>
<text text-anchor="middle" x="2900" y="-1655.2" font-family="Helvetica,sans-Serif" font-size="11.00">nome</text>
</g>
<!-- a_PRODUTOS_categoria -->
<g id="node10" class="node">
<title>a_PRODUTOS_categoria</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2871" cy="-1837" rx="43" ry="15"/>
<text text-anchor="middle" x="2871" y="-1834.2" font-family="Helvetica,sans-Serif" font-size="11.00">categoria</text>
</g>
<!-- a_PRODUTOS_preco -->
<g id="node11" class="node">
<title>a_PRODUTOS_preco</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2722" cy="-1939" rx="30.5" ry="15"/>
<text text-anchor="middle" x="2722" y="-1936.2" font-family="Helvetica,sans-Serif" font-size="11.00">preco</text>
</g>
<!-- a_PRODUTOS_emoji -->
<g id="node12" class="node">
<title>a_PRODUTOS_emoji</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2545" cy="-1901" rx="30.5" ry="15"/>
<text text-anchor="middle" x="2545" y="-1898.2" font-family="Helvetica,sans-Serif" font-size="11.00">emoji</text>
</g>
<!-- PEDIDOS -->
<g id="node13" class="node">
<title>PEDIDOS</title>
<polygon fill="#d0d0d0" stroke="#333333" stroke-width="1.8" points="1434.5,-633 1319.5,-633 1319.5,-593 1434.5,-593 1434.5,-633"/>
<text text-anchor="start" x="1344.5" y="-610.6" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="13.00">PEDIDOS</text>
</g>
<!-- a_PEDIDOS_id -->
<g id="node14" class="node">
<title>a_PEDIDOS_id</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="868" cy="-505" rx="30.5" ry="15"/>
<text text-anchor="start" x="863" y="-503.2" font-family="Helvetica,sans-Serif" text-decoration="underline" font-size="11.00">id</text>
</g>
<!-- a_PEDIDOS_subtotal -->
<g id="node15" class="node">
<title>a_PEDIDOS_subtotal</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="822" cy="-384" rx="39" ry="15"/>
<text text-anchor="middle" x="822" y="-381.2" font-family="Helvetica,sans-Serif" font-size="11.00">subtotal</text>
</g>
<!-- a_PEDIDOS_frete -->
<g id="node16" class="node">
<title>a_PEDIDOS_frete</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="940" cy="-331" rx="30.5" ry="15"/>
<text text-anchor="middle" x="940" y="-328.2" font-family="Helvetica,sans-Serif" font-size="11.00">frete</text>
</g>
<!-- a_PEDIDOS_desconto -->
<g id="node17" class="node">
<title>a_PEDIDOS_desconto</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="940" cy="-202" rx="39" ry="15"/>
<text text-anchor="middle" x="940" y="-199.2" font-family="Helvetica,sans-Serif" font-size="11.00">desconto</text>
</g>
<!-- a_PEDIDOS_total -->
<g id="node18" class="node">
<title>a_PEDIDOS_total</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1068" cy="-194" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1068" y="-191.2" font-family="Helvetica,sans-Serif" font-size="11.00">total</text>
</g>
<!-- a_PEDIDOS_cupom -->
<g id="node19" class="node">
<title>a_PEDIDOS_cupom</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1114" cy="-74" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1114" y="-71.2" font-family="Helvetica,sans-Serif" font-size="11.00">cupom</text>
</g>
<!-- a_PEDIDOS_forma_pagamento -->
<g id="node20" class="node">
<title>a_PEDIDOS_forma_pagamento</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1237" cy="-112" rx="62.5" ry="15"/>
<text text-anchor="middle" x="1237" y="-109.2" font-family="Helvetica,sans-Serif" font-size="11.00">forma_pagamento</text>
</g>
<!-- a_PEDIDOS_cep -->
<g id="node21" class="node">
<title>a_PEDIDOS_cep</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1323" cy="-15" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1323" y="-12.2" font-family="Helvetica,sans-Serif" font-size="11.00">cep</text>
</g>
<!-- a_PEDIDOS_rua -->
<g id="node22" class="node">
<title>a_PEDIDOS_rua</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1424" cy="-95" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1424" y="-92.2" font-family="Helvetica,sans-Serif" font-size="11.00">rua</text>
</g>
<!-- a_PEDIDOS_numero -->
<g id="node23" class="node">
<title>a_PEDIDOS_numero</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1538" cy="-35" rx="33" ry="15"/>
<text text-anchor="middle" x="1538" y="-32.2" font-family="Helvetica,sans-Serif" font-size="11.00">numero</text>
</g>
<!-- a_PEDIDOS_complemento -->
<g id="node24" class="node">
<title>a_PEDIDOS_complemento</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1605" cy="-146" rx="49.5" ry="15"/>
<text text-anchor="middle" x="1605" y="-143.2" font-family="Helvetica,sans-Serif" font-size="11.00">complemento</text>
</g>
<!-- a_PEDIDOS_bairro -->
<g id="node25" class="node">
<title>a_PEDIDOS_bairro</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1733" cy="-130" rx="33" ry="15"/>
<text text-anchor="middle" x="1733" y="-127.2" font-family="Helvetica,sans-Serif" font-size="11.00">bairro</text>
</g>
<!-- a_PEDIDOS_cidade -->
<g id="node26" class="node">
<title>a_PEDIDOS_cidade</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1756" cy="-257" rx="33" ry="15"/>
<text text-anchor="middle" x="1756" y="-254.2" font-family="Helvetica,sans-Serif" font-size="11.00">cidade</text>
</g>
<!-- a_PEDIDOS_estado -->
<g id="node27" class="node">
<title>a_PEDIDOS_estado</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1881" cy="-288" rx="33" ry="15"/>
<text text-anchor="middle" x="1881" y="-285.2" font-family="Helvetica,sans-Serif" font-size="11.00">estado</text>
</g>
<!-- a_PEDIDOS_status -->
<g id="node28" class="node">
<title>a_PEDIDOS_status</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1858" cy="-415" rx="33" ry="15"/>
<text text-anchor="middle" x="1858" y="-412.2" font-family="Helvetica,sans-Serif" font-size="11.00">status</text>
</g>
<!-- a_PEDIDOS_criado_em -->
<g id="node29" class="node">
<title>a_PEDIDOS_criado_em</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1964" cy="-488" rx="43" ry="15"/>
<text text-anchor="middle" x="1964" y="-485.2" font-family="Helvetica,sans-Serif" font-size="11.00">criado_em</text>
</g>
<!-- CUPONS -->
<g id="node30" class="node">
<title>CUPONS</title>
<polygon fill="#d0d0d0" stroke="#333333" stroke-width="1.8" points="334.5,-1233 219.5,-1233 219.5,-1193 334.5,-1193 334.5,-1233"/>
<text text-anchor="start" x="246" y="-1210.6" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="13.00">CUPONS</text>
</g>
<!-- a_CUPONS_id -->
<g id="node31" class="node">
<title>a_CUPONS_id</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="235" cy="-1449" rx="30.5" ry="15"/>
<text text-anchor="start" x="230" y="-1447.2" font-family="Helvetica,sans-Serif" text-decoration="underline" font-size="11.00">id</text>
</g>
<!-- a_CUPONS_codigo -->
<g id="node32" class="node">
<title>a_CUPONS_codigo</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="116" cy="-1391" rx="33" ry="15"/>
<text text-anchor="middle" x="116" y="-1388.2" font-family="Helvetica,sans-Serif" font-size="11.00">codigo</text>
</g>
<!-- a_CUPONS_percentual -->
<g id="node33" class="node">
<title>a_CUPONS_percentual</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="46" cy="-1279" rx="46" ry="15"/>
<text text-anchor="middle" x="46" y="-1276.2" font-family="Helvetica,sans-Serif" font-size="11.00">percentual</text>
</g>
<!-- a_CUPONS_usado -->
<g id="node34" class="node">
<title>a_CUPONS_usado</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="46" cy="-1147" rx="30.5" ry="15"/>
<text text-anchor="middle" x="46" y="-1144.2" font-family="Helvetica,sans-Serif" font-size="11.00">usado</text>
</g>
<!-- a_CUPONS_criado_em -->
<g id="node35" class="node">
<title>a_CUPONS_criado_em</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="116" cy="-1035" rx="43" ry="15"/>
<text text-anchor="middle" x="116" y="-1032.2" font-family="Helvetica,sans-Serif" font-size="11.00">criado_em</text>
</g>
<!-- a_CUPONS_usado_em -->
<g id="node36" class="node">
<title>a_CUPONS_usado_em</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="235" cy="-977" rx="39" ry="15"/>
<text text-anchor="middle" x="235" y="-974.2" font-family="Helvetica,sans-Serif" font-size="11.00">usado_em</text>
</g>
<!-- Favorita -->
<g id="node37" class="node">
<title>Favorita</title>
<polygon fill="#bdbdbd" stroke="#333333" stroke-width="1.5" points="2027,-2254.5 1958.5,-2213 2027,-2171.5 2095.5,-2213 2027,-2254.5"/>
<text text-anchor="start" x="2001" y="-2215.2" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="11.00">Favorita</text>
<text text-anchor="start" x="2004" y="-2205.8" font-family="Helvetica,sans-Serif" font-size="9.00">(favoritos)</text>
</g>
<!-- Adiciona -->
<g id="node38" class="node">
<title>Adiciona</title>
<polygon fill="#bdbdbd" stroke="#333333" stroke-width="1.5" points="2027,-1754.5 1958.5,-1713 2027,-1671.5 2095.5,-1713 2027,-1754.5"/>
<text text-anchor="start" x="2000.5" y="-1715.2" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="11.00">Adiciona</text>
<text text-anchor="start" x="2004" y="-1705.8" font-family="Helvetica,sans-Serif" font-size="9.00">(carrinho)</text>
</g>
<!-- a_Adiciona_tamanho -->
<g id="node39" class="node">
<title>a_Adiciona_tamanho</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2112" cy="-1860" rx="36" ry="15"/>
<text text-anchor="start" x="2087.5" y="-1858.2" font-family="Helvetica,sans-Serif" text-decoration="underline" font-size="11.00">tamanho</text>
</g>
<!-- a_Adiciona_quantidade -->
<g id="node40" class="node">
<title>a_Adiciona_quantidade</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2112" cy="-1566" rx="46" ry="15"/>
<text text-anchor="middle" x="2112" y="-1563.2" font-family="Helvetica,sans-Serif" font-size="11.00">quantidade</text>
</g>
<!-- Avalia -->
<g id="node41" class="node">
<title>Avalia</title>
<polygon fill="#bdbdbd" stroke="#333333" stroke-width="1.5" points="2027,-1254.5 1958.5,-1213 2027,-1171.5 2095.5,-1213 2027,-1254.5"/>
<text text-anchor="start" x="2007.5" y="-1215.2" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="11.00">Avalia</text>
<text text-anchor="start" x="2000" y="-1205.8" font-family="Helvetica,sans-Serif" font-size="9.00">(avaliacoes)</text>
</g>
<!-- a_Avalia_nota -->
<g id="node42" class="node">
<title>a_Avalia_nota</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="1918" cy="-1057" rx="30.5" ry="15"/>
<text text-anchor="middle" x="1918" y="-1054.2" font-family="Helvetica,sans-Serif" font-size="11.00">nota</text>
</g>
<!-- a_Avalia_comentario -->
<g id="node43" class="node">
<title>a_Avalia_comentario</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2027" cy="-1023" rx="46" ry="15"/>
<text text-anchor="middle" x="2027" y="-1020.2" font-family="Helvetica,sans-Serif" font-size="11.00">comentario</text>
</g>
<!-- a_Avalia_avaliado_em -->
<g id="node44" class="node">
<title>a_Avalia_avaliado_em</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2136" cy="-1057" rx="49.5" ry="15"/>
<text text-anchor="middle" x="2136" y="-1054.2" font-family="Helvetica,sans-Serif" font-size="11.00">avaliado_em</text>
</g>
<!-- Contém -->
<g id="node45" class="node">
<title>Contém</title>
<polygon fill="#bdbdbd" stroke="#333333" stroke-width="1.5" points="2377,-904.5 2308.5,-863 2377,-821.5 2445.5,-863 2377,-904.5"/>
<text text-anchor="start" x="2353" y="-865.2" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="11.00">Contém</text>
<text text-anchor="start" x="2344.5" y="-855.8" font-family="Helvetica,sans-Serif" font-size="9.00">(pedido_itens)</text>
</g>
<!-- a_Contem_id -->
<g id="node46" class="node">
<title>a_Contem_id</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2309" cy="-675" rx="30.5" ry="15"/>
<text text-anchor="start" x="2304" y="-673.2" font-family="Helvetica,sans-Serif" text-decoration="underline" font-size="11.00">id</text>
</g>
<!-- a_Contem_nome_produto -->
<g id="node47" class="node">
<title>a_Contem_nome_produto</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2425" cy="-669" rx="52.5" ry="15"/>
<text text-anchor="middle" x="2425" y="-666.2" font-family="Helvetica,sans-Serif" font-size="11.00">nome_produto</text>
</g>
<!-- a_Contem_tamanho -->
<g id="node48" class="node">
<title>a_Contem_tamanho</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2524" cy="-728" rx="36" ry="15"/>
<text text-anchor="middle" x="2524" y="-725.2" font-family="Helvetica,sans-Serif" font-size="11.00">tamanho</text>
</g>
<!-- a_Contem_quantidade -->
<g id="node49" class="node">
<title>a_Contem_quantidade</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2575" cy="-833" rx="46" ry="15"/>
<text text-anchor="middle" x="2575" y="-830.2" font-family="Helvetica,sans-Serif" font-size="11.00">quantidade</text>
</g>
<!-- a_Contem_preco_unitario -->
<g id="node50" class="node">
<title>a_Contem_preco_unitario</title>
<ellipse fill="#e8e8e8" stroke="#333333" cx="2558" cy="-948" rx="59" ry="15"/>
<text text-anchor="middle" x="2558" y="-945.2" font-family="Helvetica,sans-Serif" font-size="11.00">preco_unitario</text>
</g>
<!-- Realiza -->
<g id="node51" class="node">
<title>Realiza</title>
<polygon fill="#bdbdbd" stroke="#333333" stroke-width="1.5" points="1377,-1204.5 1308.5,-1163 1377,-1121.5 1445.5,-1163 1377,-1204.5"/>
<text text-anchor="start" x="1354" y="-1165.2" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="11.00">Realiza</text>
<text text-anchor="start" x="1355.5" y="-1155.8" font-family="Helvetica,sans-Serif" font-size="9.00">(pedidos)</text>
</g>
<!-- Possui -->
<g id="node52" class="node">
<title>Possui</title>
<polygon fill="#bdbdbd" stroke="#333333" stroke-width="1.5" points="827,-1504.5 758.5,-1463 827,-1421.5 895.5,-1463 827,-1504.5"/>
<text text-anchor="start" x="806.5" y="-1465.2" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="11.00">Possui</text>
<text text-anchor="start" x="806.5" y="-1455.8" font-family="Helvetica,sans-Serif" font-size="9.00">(cupons)</text>
</g>
<!-- Aplicado em -->
<g id="node53" class="node">
<title>Aplicado em</title>
<polygon fill="#bdbdbd" stroke="#333333" stroke-width="1.5" points="827,-954.5 758.5,-913 827,-871.5 895.5,-913 827,-954.5"/>
<text text-anchor="start" x="789" y="-915.2" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="11.00">Aplicado em</text>
<text text-anchor="start" x="806.5" y="-905.8" font-family="Helvetica,sans-Serif" font-size="9.00">(cupons)</text>
</g>
<!-- c_98 -->
<g id="node54" class="node">
<title>c_98</title>
<text text-anchor="start" x="1430.5" y="-1765.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_100 -->
<g id="node55" class="node">
<title>c_100</title>
<text text-anchor="start" x="2590.5" y="-1740.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_102 -->
<g id="node56" class="node">
<title>c_102</title>
<text text-anchor="start" x="1458.5" y="-1726.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_104 -->
<g id="node57" class="node">
<title>c_104</title>
<text text-anchor="start" x="2582.5" y="-1694.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_106 -->
<g id="node58" class="node">
<title>c_106</title>
<text text-anchor="start" x="1450.5" y="-1680.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_108 -->
<g id="node59" class="node">
<title>c_108</title>
<text text-anchor="start" x="2610.5" y="-1655.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_110 -->
<g id="node60" class="node">
<title>c_110</title>
<text text-anchor="start" x="1388" y="-1640.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">1</text>
</g>
<!-- c_112 -->
<g id="node61" class="node">
<title>c_112</title>
<text text-anchor="start" x="1354.5" y="-680.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_114 -->
<g id="node62" class="node">
<title>c_114</title>
<text text-anchor="start" x="1451.5" y="-642.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_116 -->
<g id="node63" class="node">
<title>c_116</title>
<text text-anchor="start" x="2656.5" y="-1639.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_118 -->
<g id="node64" class="node">
<title>c_118</title>
<text text-anchor="start" x="1299" y="-1666.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">1</text>
</g>
<!-- c_120 -->
<g id="node65" class="node">
<title>c_120</title>
<text text-anchor="start" x="343.5" y="-1254.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_122 -->
<g id="node66" class="node">
<title>c_122</title>
<text text-anchor="start" x="355.5" y="-1191.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">N</text>
</g>
<!-- c_124 -->
<g id="node67" class="node">
<title>c_124</title>
<text text-anchor="start" x="1287" y="-629.3" font-family="Helvetica,sans-Serif" font-weight="bold" font-size="14.00">1</text>
</g>
</g>
<metadata><c2pa:manifest>AAAWgmp1bWIAAAAeanVtZGMycGEAEQAQgAAAqgA4m3EDYzJwYQAAABZcanVtYgAAAEdqdW1kYzJtYQARABCAAACqADibcQN1cm46YzJwYTplZDE4M2U4ZS03MGE4LTQ3ZDgtYTVmMS1lMmZiYjUzNDczMWEAAAADl2p1bWIAAAApanVtZGMyYXMAEQAQgAAAqgA4m3EDYzJwYS5hc3NlcnRpb25zAAAAALxqdW1iAAAARGp1bWRjYm9yABEAEIAAAKoAOJtxE2MycGEuaW5ncmVkaWVudC52MwAAAAAYYzJzaG51EdTjBxcCUl01VkY9aj8AAABwY2JvcqNpZGM6Zm9ybWF0bWltYWdlL3N2Zyt4bWxqaW5zdGFuY2VJRHgseG1wOmlpZDo2M2E0ODRmNC04OTRjLTQyMzktYjNhMC1jNjlhMGY1OGNhOTBscmVsYXRpb25zaGlwaHBhcmVudE9mAAAB4mp1bWIAAABBanVtZGNib3IAEQAQgAAAqgA4m3ETYzJwYS5hY3Rpb25zLnYyAAAAABhjMnNoT7ovFWx1mVZrq05OpAL8IwAAAZljYm9yomdhY3Rpb25zgqJmYWN0aW9ua2MycGEub3BlbmVkanBhcmFtZXRlcnOha2luZ3JlZGllbnRzgaJjdXJseC1zZWxmI2p1bWJmPWMycGEuYXNzZXJ0aW9ucy9jMnBhLmluZ3JlZGllbnQudjNkaGFzaFggtkPK1ZQmrdsEzXuGnJ9cHbAccIxRcdjg4WaEgmGKUHekZmFjdGlvbngdY29tLmFudGhyb3BpYy5jbGF1ZGUucHJvdmlkZWRqcGFyYW1ldGVyc6F4H2NvbS5hbnRocm9waWMub3JpZ2luLWNvbmZpZGVuY2VndW5rbm93bmtkZXNjcmlwdGlvbnhmQ2xhdWRlIHByb3ZpZGVkIHRoaXMgZmlsZSBhdCB0aGUgcmVxdWVzdCBvZiBhIHVzZXIgYW5kIG1heSBoYXZlIGNyZWF0ZWQgb3IgbW9kaWZpZWQgdGhlIGZpbGUgY29udGVudHMubXNvZnR3YXJlQWdlbnShZG5hbWVmQ2xhdWRlcmFsbEFjdGlvbnNJbmNsdWRlZPUAAADIanVtYgAAAEBqdW1kY2JvcgARABCAAACqADibcRNjMnBhLmhhc2guZGF0YQAAAAAYYzJzaFkTkDN62EP4gtp0XYqtVVUAAACAY2JvcqVjYWxnZnNoYTI1NmNwYWRMAAAAAAAAAAAAAAAAZGhhc2hYIKQ+oSjHHE/nj1o8qEq5TyPJrAm9lLYhvhfeOGWVjdbRZG5hbWVuanVtYmYgbWFuaWZlc3RqZXhjbHVzaW9uc4GiZXN0YXJ0GYH8Zmxlbmd0aBkeBAAAAj5qdW1iAAAAJ2p1bWRjMmNsABEAEIAAAKoAOJtxA2MycGEuY2xhaW0udjIAAAACD2Nib3KlY2FsZ2ZzaGEyNTZpc2lnbmF0dXJleE1zZWxmI2p1bWJmPS9jMnBhL3VybjpjMnBhOmVkMTgzZThlLTcwYTgtNDdkOC1hNWYxLWUyZmJiNTM0NzMxYS9jMnBhLnNpZ25hdHVyZWppbnN0YW5jZUlEeCx4bXA6aWlkOjVkODRjNGYxLTQ1NmQtNDA3Zi04YzQzLWQzODg1OTJkYTc5ZXJjcmVhdGVkX2Fzc2VydGlvbnODomN1cmx4LXNlbGYjanVtYmY9YzJwYS5hc3NlcnRpb25zL2MycGEuaW5ncmVkaWVudC52M2RoYXNoWCC2Q8rVlCat2wTNe4acn1wdsBxwjFFx2ODhZoSCYYpQd6JjdXJseCpzZWxmI2p1bWJmPWMycGEuYXNzZXJ0aW9ucy9jMnBhLmFjdGlvbnMudjJkaGFzaFggNuvgwM1EGZS6KFLmBsCluPL5dPeaz6Ibu70f2VqCV8uiY3VybHgpc2VsZiNqdW1iZj1jMnBhLmFzc2VydGlvbnMvYzJwYS5oYXNoLmRhdGFkaGFzaFggG5ACPAk38uGRKYyN+cjr4iMtbuGcCtsyBv7LRSgoc2t0Y2xhaW1fZ2VuZXJhdG9yX2luZm+jZG5hbWVvQW50aHJvcGljIEZpbGVzZ3ZlcnNpb25lMS4wLjBrc3BlY1ZlcnNpb25lMi40LjAAABA4anVtYgAAAChqdW1kYzJjcwARABCAAACqADibcQNjMnBhLnNpZ25hdHVyZQAAABAIY2JvctKEWQISogEmGCFZAgowggIGMIIBjaADAgECAhRA5aAK7sI50L64g/oGQgU9Z1UTADAKBggqhkjOPQQDAzBJMRcwFQYDVQQKEw5BbnRocm9waWMsIFBCQzEuMCwGA1UEAxMlQW50aHJvcGljIENvbnRlbnQgQ3JlZGVudGlhbHMgUm9vdCBDQTAeFw0yNjA4MDcxODQzNTZaFw0yODA4MDYxOTQzNTZaMEQxFzAVBgNVBAoTDkFudGhyb3BpYywgUEJDMSkwJwYDVQQDEyBBbnRocm9waWMgQ2xhdWRlIENvbnRlbnQgU2lnbmluZzBZMBMGByqGSM49AgEGCCqGSM49AwEHA0IABJh6CmvLUBgFFNU0vUKlOVtE6djd17L5SuwX0LemFisBM3dkd/3cyjxFA3Qo5S46fX0/ihY0VZ7mfb9KF703t5OjWDBWMA4GA1UdDwEB/wQEAwIHgDAVBgNVHSUEDjAMBgorBgEEAYPoXgIBMAwGA1UdEwEB/wQCMAAwHwYDVR0jBBgwFoAUzlHiBIFOZFsj+OPEz5o+nMHXXMIwCgYIKoZIzj0EAwMDZwAwZAIwMXMdFJ4BetLLVY7ORuE9noqbbAZOZn/aArXyTwFAZfKrPzxF2vPoJNf1+UCdg1XGAjBwX1zd9WGqYkqmL5SFqw1QySjr1zJfpJM9+1rdDwSPLMOPOjKuiXjoU/pUUeG9RwmhY3BhZFkNngAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAPZYQD8J9x5R+Ge2CLiPAjvpwRhoQxFw+of1N032s/rMowUfaHz2DrIsKEe89OEkMGUXIxFEz+MuHtSpSS8O9WWpC2M=</c2pa:manifest></metadata></svg>
ploading DER_Chen_fio_e_trama.svg…]()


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

## Autor

Projeto desenvolvido para o curso do **SENAI** — grupo Azura
