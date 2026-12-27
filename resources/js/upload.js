const FORMATOS = ['B', 'KB', 'MB', 'GB'];

function tamanhoLegivel(bytes) {
    let i = 0;
    let valor = bytes;
    while (valor >= 1024 && i < FORMATOS.length - 1) {
        valor /= 1024;
        i++;
    }
    return `${valor.toFixed(i ? 1 : 0)} ${FORMATOS[i]}`;
}

function extensao(nome) {
    return (nome.split('.').pop() || '').toLowerCase();
}

let carregandoFilePond = null;
function carregarFilePond() {
    carregandoFilePond ??= Promise.all([
        import('filepond'),
        import('filepond/locale/pt-br.js'),
        import('filepond-plugin-image-preview'),
        import('filepond-plugin-file-validate-size'),
        import('filepond-plugin-image-exif-orientation'),
        import('filepond/dist/filepond.min.css'),
        import('filepond-plugin-image-preview/dist/filepond-plugin-image-preview.min.css'),
    ]).then(([filepond, ptBr, imagePreview, validateSize, exifOrientation]) => {
        filepond.registerPlugin(imagePreview.default, validateSize.default, exifOrientation.default);
        filepond.setOptions(ptBr.default);
        return filepond;
    });
    return carregandoFilePond;
}

class CampoUpload {
    constructor(input, config, FilePond) {
        this.input = input;
        this.config = config;
        this.FilePond = FilePond;
        this.enviando = false;

        this.raiz = input.closest('[data-admin-upload-raiz]');
        this.botaoEnviar = this.raiz.querySelector('[data-admin-upload-enviar]');
        this.botaoLimpar = this.raiz.querySelector('[data-admin-upload-limpar]');
        this.erro = this.raiz.querySelector('[data-admin-upload-erro]');

        input.closest('.input-group')?.classList.add('d-none');
        const alvo = document.createElement('div');
        this.raiz.querySelector('.admin-upload-lista').appendChild(alvo);

        const maxKb = Number(config.maxFileSize || 0);
        const maxQtd = Number(config.maxFileCount || 0);
        const aceitaSoImagens = (input.accept || '').split(',').every((t) => t.trim().startsWith('image/'));

        this.pond = FilePond.create(alvo, {
            allowMultiple: input.multiple,
            maxFiles: input.multiple && maxQtd ? maxQtd : null,
            maxFileSize: maxKb ? `${maxKb}KB` : null,
            acceptedFileTypes: input.accept ? input.accept.split(',').map((t) => t.trim()) : [],
            credits: false,
            instantUpload: false,
            allowProcess: false,
            allowRevert: false,
            allowReorder: false,
            dropOnPage: false,
            imagePreviewHeight: 140,
            labelIdle: `<i class="fas fa-cloud-upload-alt me-2 fs-5 align-middle"></i>Arraste ${input.multiple ? 'os arquivos' : 'o arquivo'} aqui ou <span class="filepond--label-action">clique para escolher</span>`
                + (config.allowedFileExtensions?.length ? `<small class="d-block mt-1">${config.allowedFileExtensions.join(', ')}</small>` : ''),
            beforeAddFile: (item) => this.validarExtensao(item.file),
            onupdatefiles: () => this.atualizado(),
            onwarning: (aviso) => {
                if (aviso?.body === 'Max files') this.mostrarErro(`Selecione no máximo ${maxQtd} arquivo(s).`);
            },
            server: this.modoAjax ? { process: (...args) => this.enviar(...args) } : null,
        });

        this.pond.element.closest('[data-admin-upload-raiz]').classList.add('admin-upload--pronto');
        if (input.multiple && aceitaSoImagens) this.raiz.classList.add('admin-upload--grade');

        this.botaoEnviar?.addEventListener('click', () => this.enviarTodos());
        this.botaoLimpar?.addEventListener('click', () => this.limpar());

        input.adminUpload = this;
    }

    get modoAjax() {
        return Boolean(this.config.uploadUrl);
    }

    mostrarErro(mensagem) {
        if (!this.erro) return;
        this.erro.textContent = mensagem || '';
        this.erro.classList.toggle('d-none', !mensagem);
    }

    validarExtensao(arquivo) {
        const permitidas = (this.config.allowedFileExtensions || []).map((e) => e.toLowerCase());
        if (permitidas.length && arquivo?.name && !permitidas.includes(extensao(arquivo.name))) {
            this.mostrarErro(`O arquivo "${arquivo.name}" não é permitido. Extensões aceitas: ${permitidas.join(', ')}.`);
            return false;
        }
        return true;
    }

    atualizado() {
        const itens = this.pond.getFiles();
        const temArquivos = itens.length > 0;
        if (!temArquivos) this.mostrarErro(null);

        this.botaoEnviar?.classList.toggle('d-none', !temArquivos || !this.modoAjax);
        this.botaoLimpar?.classList.toggle('d-none', !temArquivos);

        if (!this.modoAjax) {
            const transferencia = new DataTransfer();
            itens.forEach((item) => {
                if (item.file instanceof File) transferencia.items.add(item.file);
            });
            this.input.files = transferencia.files;
            this.input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    limpar() {
        this.pond.removeFiles();
        this.input.value = '';
        this.mostrarErro(null);
        this.botaoEnviar?.classList.add('d-none');
        this.botaoLimpar?.classList.add('d-none');
    }

    async enviarTodos() {
        if (this.enviando || !this.modoAjax) return;
        this.enviando = true;
        this.botaoEnviar.disabled = true;
        this.mostrarErro(null);

        const { FileStatus } = this.FilePond;
        const pendentes = this.pond.getFiles().filter((i) => i.status !== FileStatus.PROCESSING_COMPLETE);
        for (const item of pendentes) {
            await this.pond.processFile(item.id).catch(() => null);
        }

        this.enviando = false;
        this.botaoEnviar.disabled = false;

        const itens = this.pond.getFiles();
        if (itens.length && itens.every((i) => i.status === FileStatus.PROCESSING_COMPLETE)) {
            this.input.dispatchEvent(new CustomEvent('admin-upload:concluido', {
                bubbles: true,
                detail: { arquivos: itens.map((i) => i.file) },
            }));
        }
    }

    enviar(_campo, arquivo, _metadados, concluir, falhar, progresso, abortar) {
        const extra = { ...(this.config.uploadExtraData || {}) };

        const antes = new CustomEvent('admin-upload:antes-envio', {
            bubbles: true,
            cancelable: true,
            detail: { extra, arquivo, mensagem: null },
        });
        if (!this.input.dispatchEvent(antes)) {
            const mensagem = antes.detail.mensagem || 'Envio cancelado.';
            this.mostrarErro(mensagem);
            falhar(mensagem);
            return { abort: abortar };
        }

        const dados = new FormData();
        dados.append(this.input.name, arquivo, arquivo.name);
        Object.entries(extra).forEach(([chave, valor]) => {
            if (!dados.has(chave)) dados.append(chave, valor ?? '');
        });

        const xhr = new XMLHttpRequest();
        xhr.open('POST', this.config.uploadUrl);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrf) xhr.setRequestHeader('X-CSRF-TOKEN', csrf);

        xhr.upload.addEventListener('progress', (e) => progresso(e.lengthComputable, e.loaded, e.total));

        xhr.addEventListener('load', () => {
            let corpo = null;
            try { corpo = JSON.parse(xhr.responseText); } catch (e) {}

            if (xhr.status >= 200 && xhr.status < 300 && !(corpo && corpo.error)) {
                concluir(String(corpo?.id ?? ''));
                this.input.dispatchEvent(new CustomEvent('admin-upload:enviado', {
                    bubbles: true,
                    detail: { resposta: corpo, arquivo },
                }));
                return;
            }

            const mensagem = corpo?.error
                || (corpo?.errors && Object.values(corpo.errors).flat()[0])
                || corpo?.message
                || `Falha ao enviar "${arquivo.name}" (HTTP ${xhr.status}).`;
            this.falha(arquivo, mensagem);
            falhar(mensagem);
        });

        xhr.addEventListener('error', () => {
            const mensagem = `Falha de conexão ao enviar "${arquivo.name}".`;
            this.falha(arquivo, mensagem);
            falhar(mensagem);
        });

        xhr.send(dados);

        return {
            abort: () => {
                xhr.abort();
                abortar();
            },
        };
    }

    falha(arquivo, mensagem) {
        this.mostrarErro(mensagem);
        this.input.dispatchEvent(new CustomEvent('admin-upload:erro', { bubbles: true, detail: { mensagem, arquivo } }));
    }
}

export function iniciarUploads(raiz = document) {
    const inputs = [...raiz.querySelectorAll('input[type="file"][data-admin-upload]')]
        .filter((input) => !input.adminUpload && !input.dataset.adminUploadIniciando);
    if (!inputs.length) return;

    inputs.forEach((input) => { input.dataset.adminUploadIniciando = '1'; });

    carregarFilePond().then((FilePond) => {
        inputs.forEach((input) => {
            let config = {};
            try {
                config = JSON.parse(input.getAttribute('data-admin-upload') || '{}');
            } catch (e) {
                console.warn('Configuração de upload inválida', input, e);
            }
            new CampoUpload(input, config, FilePond);
        });
    }).catch((e) => {
        console.error('Falha ao carregar o FilePond', e);
        inputs.forEach((input) => { delete input.dataset.adminUploadIniciando; });
    });
}

export { tamanhoLegivel };
