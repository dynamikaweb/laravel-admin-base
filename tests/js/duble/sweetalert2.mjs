const abertos = [];
let resposta = { isConfirmed: true };

const Swal = {
    abertos,
    responder: (valor) => { resposta = valor; },
    fire: async (opcoes) => { abertos.push(opcoes); return resposta; },
    mixin: () => ({ fire: (opcoes) => abertos.push(opcoes) }),
};

export default Swal;
