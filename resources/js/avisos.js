import Swal from 'sweetalert2';

const VERMELHO = '#d33';
const AZUL = '#3085d6';

window.Swal = Swal;

const Toast = Swal.mixin({
    toast: true,
    position: 'bottom-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    customClass: { popup: 'colored-toast' },
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

export function showToast(icone, mensagem, tipo) {
    Toast.fire({
        icon: icone,
        title: mensagem,
        background: tipo === 'success' ? '#28a745' : '#dc3545',
        color: '#fff',
        iconColor: '#fff',
    });
}

async function confirmar(opcoes) {
    const resposta = await Swal.fire({
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: VERMELHO,
        cancelButtonColor: AZUL,
        cancelButtonText: 'Cancelar',
        ...opcoes,
    });
    return resposta.isConfirmed;
}

export async function confirmDeleteForm(id) {
    if (await confirmar({ title: 'Tem certeza?', text: 'Deseja realmente excluir este registro?', confirmButtonText: 'Sim, excluir!' })) {
        document.getElementById(`form-delete-${id}`).submit();
    }
}

export async function confirmDelete(id, mensagem = null) {
    if (await confirmar({
        title: 'Você tem certeza?',
        text: mensagem || 'Esta ação não poderá ser revertida!',
        confirmButtonColor: AZUL,
        cancelButtonColor: VERMELHO,
        confirmButtonText: 'Sim, deletar!',
    })) {
        window.Livewire.dispatch('triggerDelete', { id });
    }
}

const dadosDo = (evento) => evento.detail?.[0] ?? evento.detail;
const avisarTabela = (nome) => window.dispatchEvent(new CustomEvent(nome));

const AO_RECEBER = {
    'swal:notify': ({ title, text }) => Swal.fire({ title, text, icon: 'warning' }),
    'swal:success': ({ title, text }) => Swal.fire({ title, text, icon: 'success', timer: 3000, showConfirmButton: false }),
    'swal:error': ({ title, text, html }) => Swal.fire({ title, ...(html ? { html } : { text }), icon: 'error' }),

    'swal:confirm-delete': async ({ count }) => {
        if (await confirmar({
            title: 'Você tem certeza?',
            text: `Você está prestes a deletar ${count} registro(s)!`,
            confirmButtonColor: AZUL,
            cancelButtonColor: VERMELHO,
            confirmButtonText: 'Sim, deletar!',
        })) avisarTabela('execute-bulk-delete');
    },

    'swal:confirm-delete-digitar': async ({ count, palavra, texto }) => {
        if (await confirmar({
            title: `Excluir ${count} registro(s)?`,
            html: `${texto || 'Esta ação não poderá ser desfeita.'}<br><br>Para confirmar, digite <strong>${palavra}</strong>:`,
            input: 'text',
            inputAttributes: { autocomplete: 'off', 'aria-label': `Digite ${palavra}` },
            confirmButtonText: 'Excluir definitivamente',
            inputValidator: (valor) => ((valor || '').trim() === palavra ? null : `Digite ${palavra} para confirmar.`),
        })) avisarTabela('execute-bulk-delete');
    },

    'swal:confirm-single-delete': async () => {
        if (await confirmar({ title: 'Tem certeza?', text: 'Esta ação é irreversível!', confirmButtonText: 'Sim, excluir!' })) {
            avisarTabela('execute-single-delete');
        }
    },
};

function barrarAbaDesativada(evento) {
    if (!evento.target.closest('.nav-link')?.closest('li')?.classList.contains('disabled')) return;

    evento.preventDefault();
    evento.stopPropagation();
    showToast('error', 'Esta funcionalidade ainda não está disponível. Primeiro inclua os dados gerais!', 'danger');
}

export function iniciarAvisos() {
    Object.assign(window, { showToast, confirmDelete, confirmDeleteForm });
    Object.entries(AO_RECEBER).forEach(([nome, tratar]) => window.addEventListener(nome, (evento) => tratar(dadosDo(evento))));
    document.addEventListener('click', barrarAbaDesativada, true);
}
