import '../css/arquivos.css';
import * as bootstrap from 'bootstrap';
import { OverlayScrollbars } from 'overlayscrollbars';
import 'admin-lte';

import { iniciarComponentes } from './componentes.js';

window.bootstrap = bootstrap;

function quandoPronto(fn) {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fn);
    } else {
        fn();
    }
}

function acessibilidadeDoMenu() {
    const sidebar = document.querySelector('.app-sidebar');
    if (!sidebar || typeof MutationObserver === 'undefined') return;

    const observer = new MutationObserver((mutacoes) => {
        mutacoes.forEach((m) => {
            const link = m.target.querySelector(':scope > a.nav-link[aria-expanded]');
            if (link) link.setAttribute('aria-expanded', m.target.classList.contains('menu-open') ? 'true' : 'false');
        });
    });

    sidebar.querySelectorAll('li.nav-item').forEach((li) => {
        if (li.querySelector(':scope > ul.nav-treeview')) {
            observer.observe(li, { attributes: true, attributeFilter: ['class'] });
        }
    });
}

quandoPronto(() => {
    const sidebar = document.querySelector('.sidebar-wrapper');
    if (sidebar && window.innerWidth > 992) {
        OverlayScrollbars(sidebar, {
            scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
        });
    }

    acessibilidadeDoMenu();
    iniciarComponentes(document);
});

window.iniciarComponentes = iniciarComponentes;
document.addEventListener('livewire:navigated', () => iniciarComponentes(document));
