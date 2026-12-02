const db = require('../config/database.js');
const cripto = require('../uteis/cripto.js');

const cadastrar = async ({nome, email, senha, isadmin}) => {
    const senhaHash = cripto.gerarHash(senha);

    const [resultado] = await db.query("INSERT INTO usuarios VALUES (DEFAULT, ?, ?, ?, ?)",
        [nome, email, senhaHash, isadmin]
    );

    return {
        id: resultado.insertId,
        nome,
        email,
        isadmin
    };
};

const login = async ({ email, senha }) => {
    const [linha] = await db.query("SELECT * FROM usuarios WHERE email = ?", [email]);

    if(linha.length() == 0) {
        return [];
    }else {
        if(cripto.verificarSenha(senha, linha[0].senha) == true) {
            delete linha[0].senha;
            return linha;
        }else {
            return [];
        }
    }
};

module.exports = {
    cadastrar,
    login
}