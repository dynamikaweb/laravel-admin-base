const BOTOES = ['bold', 'italic', 'underline', 'strikethrough', 'eraser', '|', 'ul', 'ol', 'paragraph', '|',
    'link', 'image', 'table', 'hr', '|', 'undo', 'redo', '|', 'fullsize', 'source'];
const ALINHAMENTO = ['left', 'center', 'right', 'justify'];
const BOTOES_DO_DOCUMENTO = ['bold', 'italic', '|', 'paragraph', 'ul', 'ol', 'table', '|', 'undo', 'redo', '|', 'fullsize'];
const TITULOS_DO_DOCUMENTO = { p: 'Parágrafo', h2: 'Título', h3: 'Subtítulo' };
const ESTILOS_MANTIDOS = ['text-align', 'font-weight', 'font-style', 'text-decoration', 'vertical-align'];

function estilosMantidos(el) {
    const ficam = ESTILOS_MANTIDOS.map((p) => [p, el.style.getPropertyValue(p)]).filter(([, v]) => v);
    return ficam.map(([p, v]) => `${p}: ${v}`).join('; ');
}

function modoDocumento() {
    return {
        buttons: BOTOES_DO_DOCUMENTO,
        buttonsMD: BOTOES_DO_DOCUMENTO,
        buttonsSM: BOTOES_DO_DOCUMENTO,
        buttonsXS: BOTOES_DO_DOCUMENTO,
        controls: { paragraph: { list: window.Jodit.atom(TITULOS_DO_DOCUMENTO) } },
    };
}

export function limparHtmlColado(html, aceitaImagens = true, mantemEstilos = false) {
    const colado = new DOMParser().parseFromString(html, 'text/html').body;
    colado.querySelectorAll(aceitaImagens ? 'script, style, meta, link' : 'script, style, meta, link, img, picture').forEach((el) => el.remove());
    colado.querySelectorAll('*').forEach((el) => {
        const estilo = mantemEstilos ? estilosMantidos(el) : '';
        el.removeAttribute('style');
        el.removeAttribute('class');
        el.getAttributeNames().filter((nome) => nome.startsWith('on')).forEach((nome) => el.removeAttribute(nome));
        if (estilo) el.setAttribute('style', estilo);
    });
    return colado.innerHTML;
}

function avisarErro(mensagem) {
    if (typeof window.showToast === 'function') {
        window.showToast('error', mensagem, 'danger');
    } else {
        alert(mensagem);
    }
}

export function iniciarEditor(textarea, opcoes = {}) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const aceitaImagens = opcoes.imagens !== false;
    const alinha = Boolean(opcoes.alinhamento);
    const semImagem = (botoes) => (aceitaImagens ? botoes : botoes.filter((b) => b !== 'image'));
    const completos = semImagem(alinha ? BOTOES.flatMap((b) => (b === 'ul' ? [...ALINHAMENTO, '|', b] : [b])) : BOTOES);

    const editor = window.Jodit.make(textarea, {
        language: 'pt_br',
        height: opcoes.height ?? 250,
        minHeight: 150,
        buttons: completos,
        buttonsMD: completos,
        buttonsSM: semImagem(['bold', 'italic', 'ul', 'ol', 'link', 'image', 'source', 'dots']),
        buttonsXS: semImagem(['bold', 'italic', 'image', 'dots']),
        enableDragAndDropFileToEditor: aceitaImagens,
        askBeforePasteHTML: false,
        askBeforePasteFromWord: false,
        defaultActionOnPaste: 'insert_clear_html',
        showCharsCounter: false,
        showWordsCounter: false,
        showXPathInStatusbar: false,
        theme: document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'default',
        ...(opcoes.documento ? modoDocumento() : {}),
        uploader: {
            url: opcoes.uploadUrl,
            insertImageAsBase64URI: false,
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            filesVariableName: () => 'image',
            prepareData(dados) {
                dados.append('module', opcoes.modulo || 'geral');
                return dados;
            },
            isSuccess: (resposta) => typeof resposta === 'string' || Boolean(resposta?.url),
            getMessage: (resposta) => resposta?.errors?.image?.[0] ?? resposta?.message ?? 'Falha ao enviar a imagem.',
            process: (resposta) => ({
                files: [typeof resposta === 'string' ? resposta : resposta?.url].filter(Boolean),
                error: typeof resposta === 'string' || resposta?.url ? 0 : 1,
                msg: resposta?.message ?? '',
            }),
            defaultHandlerSuccess(dados) {
                (dados.files ?? []).forEach((url) => this.s.insertImage(url, null, 'auto'));
            },
            defaultHandlerError(erro) {
                avisarErro(erro?.message ?? 'Falha ao enviar a imagem.');
            },
        },
        events: {
            beforePaste(evento) {
                if (!aceitaImagens && evento.clipboardData?.files?.length) {
                    evento.preventDefault();
                    return false;
                }
                const html = evento.clipboardData?.getData('text/html');
                if (html && !evento.clipboardData?.files?.length) {
                    editor.s.insertHTML(limparHtmlColado(html, aceitaImagens, alinha));
                    evento.preventDefault();
                    return false;
                }
                return undefined;
            },
        },
    });

    textarea.joditEditor = editor;
    return editor;
}
