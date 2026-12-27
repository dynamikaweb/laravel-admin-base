import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';
import { beforeEach, test } from 'node:test';

registerHooks({
    resolve: (nome, contexto, seguir) => (nome === 'sweetalert2'
        ? { url: new URL('./duble/sweetalert2.mjs', import.meta.url).href, shortCircuit: true }
        : seguir(nome, contexto)),
});

const janela = new EventTarget();
const pagina = Object.assign(new EventTarget(), { formularios: {}, getElementById: (id) => pagina.formularios[id] });
const pedidosAoLivewire = [];
Object.assign(janela, { Livewire: { dispatch: (...dados) => pedidosAoLivewire.push(dados) } });
Object.assign(globalThis, { window: janela, document: pagina });

const { iniciarAvisos } = await import('../../resources/js/avisos.js');
iniciarAvisos();

const { Swal } = janela;
const ultimo = () => Swal.abertos.at(-1);
const avisar = async (nome, dados) => {
    janela.dispatchEvent(new CustomEvent(nome, { detail: [dados] }));
    await new Promise(setImmediate);
};
const contar = (nome) => {
    const contador = { vezes: 0 };
    janela.addEventListener(nome, () => contador.vezes++);
    return contador;
};

beforeEach(() => {
    Swal.abertos.length = 0;
    pedidosAoLivewire.length = 0;
    Swal.responder({ isConfirmed: true });
});

test('erro em texto não vira html, e a lista de bloqueados vai como html', async () => {
    await avisar('swal:error', { title: 'Erro', text: '<img onerror=x>' });
    assert.equal(ultimo().html, undefined);
    assert.equal(ultimo().text, '<img onerror=x>');

    await avisar('swal:error', { title: 'Erro', html: '<ul></ul>' });
    assert.equal(ultimo().html, '<ul></ul>');
});

test('excluir selecionados só segue depois de confirmar', async () => {
    const exclusoes = contar('execute-bulk-delete');

    Swal.responder({ isConfirmed: false });
    await avisar('swal:confirm-delete', { count: 3 });
    assert.match(ultimo().text, /3 registro/);
    assert.equal(exclusoes.vezes, 0);

    Swal.responder({ isConfirmed: true });
    await avisar('swal:confirm-delete', { count: 3 });
    assert.equal(exclusoes.vezes, 1);
});

test('exclusão com palavra digitada recusa outra palavra', async () => {
    await avisar('swal:confirm-delete-digitar', { count: 2, palavra: 'EXCLUIR' });
    assert.equal(ultimo().inputValidator(' EXCLUIR '), null);
    assert.match(ultimo().inputValidator('excluir'), /Digite EXCLUIR/);
});

test('exclusão na lixeira', async () => {
    const exclusoes = contar('execute-single-delete');
    await avisar('swal:confirm-single-delete', { id: 1 });
    assert.equal(exclusoes.vezes, 1);
});

test('botões da linha e do formulário', async () => {
    let enviados = 0;
    pagina.formularios['form-delete-7'] = { submit: () => enviados++ };

    Swal.responder({ isConfirmed: false });
    await janela.confirmDelete(7);
    await janela.confirmDeleteForm(7);
    assert.deepEqual([pedidosAoLivewire.length, enviados], [0, 0]);

    Swal.responder({ isConfirmed: true });
    await janela.confirmDelete(7, 'Some tudo');
    assert.equal(ultimo().text, 'Some tudo');
    await janela.confirmDeleteForm(7);
    assert.deepEqual(pedidosAoLivewire, [['triggerDelete', { id: 7 }]]);
    assert.equal(enviados, 1);
});
