import flatpickr from 'flatpickr';
import { Portuguese } from 'flatpickr/dist/l10n/pt.js';
import TomSelect from 'tom-select';
import Sortable from 'sortablejs';

import { iniciarArquivos } from './arquivos.js';
import { iniciarUploads } from './upload.js';

flatpickr.localize(Portuguese);

window.flatpickr = flatpickr;
window.TomSelect = TomSelect;
window.Sortable = Sortable;

let carregandoEditor = null;
function carregarEditor() {
    carregandoEditor ??= Promise.all([
        import('jodit/es2021/jodit.fat.min.js'),
        import('./editor.js'),
    ]).then(([jodit, editor]) => {
        window.Jodit = jodit.Jodit;
        return editor.iniciarEditor;
    });
    return carregandoEditor;
}

function lerJson(el, atributo) {
    const bruto = el.getAttribute(atributo);
    if (!bruto) return {};
    try {
        return JSON.parse(bruto);
    } catch (e) {
        console.warn('Configuração JSON inválida em', atributo, el, e);
        return {};
    }
}

function uma(el, chave, fn) {
    if (el.dataset[chave]) return;
    el.dataset[chave] = '1';
    fn();
}

export function iniciarComponentes(raiz = document) {
    raiz.querySelectorAll('[data-admin-data]').forEach((el) => uma(el, 'adminDataPronto', () => {
        el._flatpickr = flatpickr(el, { allowInput: true, ...lerJson(el, 'data-admin-data') });
    }));

    raiz.querySelectorAll('[data-admin-select]').forEach((el) => uma(el, 'adminSelectPronto', () => {
        el.tomselect = new TomSelect(el, {
            plugins: el.multiple ? ['remove_button'] : [],
            allowEmptyOption: true,
            maxOptions: null,
            render: { no_results: () => '<div class="no-results">Nenhum resultado</div>' },
            ...lerJson(el, 'data-admin-select'),
        });
        el.setAttribute('aria-hidden', 'true');
    }));

    raiz.querySelectorAll('[data-admin-editor]').forEach((el) => uma(el, 'adminEditorPronto', () => {
        carregarEditor().then((iniciarEditor) => iniciarEditor(el, lerJson(el, 'data-admin-editor')));
    }));

    raiz.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        window.bootstrap?.Tooltip.getOrCreateInstance(el);
    });

    iniciarArquivos(raiz);
    iniciarUploads(raiz);
}
