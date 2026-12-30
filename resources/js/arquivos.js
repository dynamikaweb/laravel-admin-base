import Sortable from 'sortablejs';

const todos = (lista, seletor) => [...lista.querySelectorAll(seletor)];
const arquivosDe = (lista) => todos(lista, '.arquivo');
const marcadosDe = (lista) => todos(lista, '.arquivo-marcar:checked');
const buscaDe = (lista) => lista.querySelector('.arquivos-busca').value.trim();
const plural = (quantos, um, varios) => `${quantos} ${quantos === 1 ? um : varios}`;

async function pedir(endereco, opcoes = {}) {
    const resposta = await fetch(endereco, {
        ...opcoes,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
        },
    });

    if (!resposta.ok) {
        const corpo = await resposta.json().catch(() => ({}));
        throw new Error(corpo.message || 'Não foi possível concluir. Tente de novo.');
    }

    return resposta;
}

const alterar = (lista, id, field, value) => pedir(lista.dataset.alterar, { method: 'POST', body: new URLSearchParams({ id, field, value }) });
const excluir = (lista, id) => pedir(lista.dataset.excluir.replace(':id', id), { method: 'DELETE' });

const avisarErro = (erro) => window.showToast('error', erro.message, 'danger');
const avisar = (mensagem) => window.showToast('success', mensagem, 'success');

function mostrarSelecao(lista) {
    const mostrados = arquivosDe(lista).length;
    const marcados = marcadosDe(lista).length;
    const caixa = lista.querySelector('.arquivos-todos input');

    caixa.checked = marcados > 0 && marcados === mostrados;
    caixa.indeterminate = marcados > 0 && marcados < mostrados;
    lista.querySelector('.arquivos-todos span').textContent = mostrados < Number(lista.dataset.encontrados)
        ? `Selecionar os ${mostrados} mostrados`
        : 'Selecionar todos';
    lista.querySelector('.arquivos-selecao').hidden = marcados === 0;
    lista.querySelector('.arquivos-selecao span').textContent = plural(marcados, 'selecionado', 'selecionados');
}

async function carregar(lista, { aPartir = 0, quantos = Number(lista.dataset.porVez) } = {}) {
    const pedido = Symbol('pedido');
    lista.pedido = pedido;

    const endereco = new URL(lista.dataset.endereco, window.location.href);
    endereco.searchParams.set('busca', buscaDe(lista));
    endereco.searchParams.set('a_partir', aPartir);
    endereco.searchParams.set('quantos', quantos);

    const html = await (await pedir(endereco)).text();
    if (lista.pedido !== pedido) return;

    const nova = new DOMParser().parseFromString(html, 'text/html').querySelector('.arquivos-lista');
    const marcados = new Set(marcadosDe(lista).map((caixa) => caixa.value));
    const grade = lista.querySelector('.arquivos');
    const gradeNova = nova.querySelector('.arquivos');

    lista.dataset.encontrados = nova.dataset.encontrados;
    grade.className = gradeNova.className;
    if (aPartir) {
        grade.append(...gradeNova.children);
    } else {
        grade.replaceChildren(...gradeNova.children);
    }

    lista.querySelector('.arquivos-vazio').replaceWith(nova.querySelector('.arquivos-vazio'));
    lista.querySelector('.arquivos-rodape').replaceWith(nova.querySelector('.arquivos-rodape'));
    lista.querySelector('.arquivos-barra').hidden = nova.querySelector('.arquivos-barra').hidden;
    lista.querySelector('.arquivos-busca').hidden = nova.querySelector('.arquivos-busca').hidden;
    todos(lista, '.arquivo-marcar').forEach((caixa) => { caixa.checked = marcados.has(caixa.value); });
    mostrarSelecao(lista);
}

const recarregar = (lista) => carregar(lista, { quantos: Math.max(arquivosDe(lista).length, Number(lista.dataset.porVez)) });

window.mostrarArquivosEnviados = async (grade, endereco) => {
    const lista = grade.querySelector('.arquivos-lista');
    const viaTudo = arquivosDe(lista).length === Number(lista.dataset.encontrados);

    lista.dataset.endereco ??= endereco;
    lista.querySelector('.arquivos-busca').value = '';
    await (viaTudo ? carregar(lista, { quantos: 0 }) : recarregar(lista));

    return arquivosDe(lista).length === Number(lista.dataset.encontrados);
};

function mover(lista, id, posicao) {
    lista.ultimaMudanca = (lista.ultimaMudanca ?? Promise.resolve()).then(() => alterar(lista, id, 'order_column', posicao));
    return lista.ultimaMudanca.finally(() => { lista.ultimaMudanca = null; });
}

async function aoArrastar(lista, { item, oldIndex, newIndex }) {
    if (oldIndex === newIndex) return;

    todos(lista, '[name="order_column"]').forEach((campo, indice) => { campo.value = indice + 1; });

    try {
        await mover(lista, item.dataset.id, newIndex + 1);
        avisar('Ordem salva!');
    } catch (erro) {
        avisarErro(erro);
        await recarregar(lista).catch(avisarErro);
    }
}

async function aoAlterar(lista, campo) {
    const { id } = campo.dataset;

    try {
        if (campo.name === 'order_column') {
            await mover(lista, id, campo.value);
            const comFoco = document.activeElement === campo;
            await recarregar(lista);
            if (comFoco) lista.querySelector(`[name="order_column"][data-id="${id}"]`)?.focus();
        } else {
            await alterar(lista, id, campo.name, campo.value);
        }
        campo.classList.remove('is-invalid');
        avisar('Alteração salva!');
    } catch (erro) {
        campo.classList.add('is-invalid');
        avisarErro(erro);
    }
}

async function aoExcluir(lista, ids, aoAndar = () => {}) {
    const { isConfirmed } = await window.Swal.fire({
        title: ids.length === 1 ? 'Excluir este arquivo?' : `Excluir ${ids.length} arquivos?`,
        text: 'Esta ação não poderá ser revertida!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sim, excluir!',
        cancelButtonText: 'Cancelar',
    });
    if (!isConfirmed) return;

    let falhas = 0;
    for (const [indice, id] of ids.entries()) {
        aoAndar(indice + 1);
        await excluir(lista, id).then(() => document.getElementById(`media-row-${id}`)?.remove(), () => { falhas += 1; });
    }

    if (falhas) {
        avisarErro(new Error(`${plural(falhas, 'arquivo não pôde ser excluído', 'arquivos não puderam ser excluídos')}.`));
    } else if ('recarregar' in lista.dataset) {
        window.location.reload();
        return;
    } else {
        avisar(ids.length === 1 ? 'Arquivo excluído!' : `${ids.length} arquivos excluídos!`);
    }

    await recarregar(lista).catch(avisarErro);
}

async function aoExcluirMarcados(lista, botao) {
    const ids = marcadosDe(lista).map((caixa) => caixa.value);
    const situacao = lista.querySelector('.arquivos-selecao span');

    botao.disabled = true;
    await aoExcluir(lista, ids, (atual) => { situacao.textContent = `Excluindo ${atual} de ${ids.length}`; });
    botao.disabled = false;
}

function marcar(lista, marcado) {
    todos(lista, '.arquivo-marcar').forEach((caixa) => { caixa.checked = marcado; });
    mostrarSelecao(lista);
}

async function aoMostrarMais(lista, botao) {
    const mostrados = arquivosDe(lista).length;
    todos(lista, '.arquivos-mais').forEach((outro) => { outro.disabled = true; });

    try {
        await carregar(lista, { aPartir: mostrados, quantos: 'tudo' in botao.dataset ? 0 : Number(lista.dataset.porVez) });
        arquivosDe(lista)[mostrados]?.querySelector('.arquivo-miniatura').focus({ preventScroll: true });
    } catch (erro) {
        avisarErro(erro);
        todos(lista, '.arquivos-mais').forEach((outro) => { outro.disabled = false; });
    }
}

function iniciarLista(lista) {
    if (lista.dataset.pronta) return;
    lista.dataset.pronta = '1';

    Sortable.create(lista.querySelector('.arquivos'), {
        handle: '.arquivo-mover',
        animation: 150,
        onEnd: (evento) => aoArrastar(lista, evento),
    });

    lista.addEventListener('change', ({ target }) => {
        if (target.matches('.update-media')) aoAlterar(lista, target);
        if (target.matches('.arquivo-marcar')) mostrarSelecao(lista);
        if (target.matches('.arquivos-todos input')) marcar(lista, target.checked);
    });

    lista.addEventListener('click', ({ target }) => {
        const botao = target.closest('button');
        if (botao?.matches('.delete-media')) aoExcluir(lista, [botao.dataset.id]);
        if (botao?.matches('.arquivos-excluir')) aoExcluirMarcados(lista, botao);
        if (botao?.matches('.arquivos-limpar')) marcar(lista, false);
        if (botao?.matches('.arquivos-mais')) aoMostrarMais(lista, botao);
    });

    const busca = lista.querySelector('.arquivos-busca');
    let espera;
    busca.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(() => carregar(lista).catch(avisarErro), 300);
    });
    busca.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter') evento.preventDefault();
    });

    mostrarSelecao(lista);
}

export function iniciarArquivos(raiz) {
    raiz.querySelectorAll('.arquivos-lista').forEach(iniciarLista);
}
