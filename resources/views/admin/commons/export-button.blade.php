@if(method_exists($this, 'podeExportar') && $this->podeExportar())
    <div class="ms-0 ms-md-2 mb-3 mb-md-0">
        <div class="btn-group d-block d-md-inline">
            <button type="button" class="lwt-btn" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <x-heroicon-o-arrow-down-tray class="lwt-btn__icon" aria-hidden="true" />
                Exportar
                <x-heroicon-m-chevron-down class="lwt-btn__caret" aria-hidden="true" />
            </button>
            <div class="dropdown-menu dropdown-menu-end" role="menu">
                <a class="dropdown-item" href="#" role="button" onclick="confirmarExportacao('excel'); return false;">
                    <i class="fas fa-file-excel text-success me-2"></i> Excel (.xlsx)
                </a>
                <a class="dropdown-item" href="#" role="button" onclick="confirmarExportacao('pdf'); return false;">
                    <i class="fas fa-file-pdf text-danger me-2"></i> PDF (.pdf)
                </a>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTermoLGPD" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-warning">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Termo de Responsabilidade (LGPD)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-4">
                    <p class="text-justify">
                        Ao realizar o download destes dados, você declara estar ciente de que o arquivo contém <strong>Informações Pessoais</strong> protegidas pela <strong>Lei Geral de Proteção de Dados (Lei nº 13.709/2018)</strong>.
                    </p>
                    <ul class="text-muted small">
                        <li>A responsabilidade pela guarda e sigilo do arquivo passa a ser exclusivamente sua.</li>
                        <li>Esta operação foi registrada com seu IP e Nome para fins de auditoria.</li>
                        <li>É vedado o compartilhamento destes dados com terceiros não autorizados.</li>
                    </ul>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" id="btnConfirmarExport" class="btn btn-warning shadow-sm fw-bold">
                        Estou ciente e desejo baixar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

@push('js')
    <script>
        var tipoExportacao = '';

        function confirmarExportacao(tipo) {
            tipoExportacao = tipo;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTermoLGPD')).show();
        }

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#btnConfirmarExport')) return;

            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTermoLGPD')).hide();

            if (tipoExportacao === 'excel') {
                @this.exportarExcel();
            } else if (tipoExportacao === 'pdf') {
                @this.exportarPdf();
            }
        });
    </script>
@endpush