@props([
    'name' => 'permissoes',
    'selecionadas' => [],
    'herdadas' => [],
    'expandido' => false,
])

@php
    $catalogo = app(\DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes::class);
    $setores = $catalogo->setores();
    $acoes = $catalogo->acoes();
    $selecionadas = array_flip((array) $selecionadas);
    $herdadas = array_flip((array) $herdadas);
    $uid = 'mp-' . \Illuminate\Support\Str::random(6);
@endphp

@once
    @push('css')
        <style>
            .mp-busca { max-width: 320px; border-radius: 999px; padding-left: .9rem; }
            .mp-toolbar-btn { border-radius: 999px; border: 1px solid var(--bs-border-color); background: transparent; color: var(--bs-secondary-color); font-weight: 500; }
            .mp-toolbar-btn:hover { background: var(--bs-tertiary-bg); color: var(--bs-body-color); }

            .mp-setor { border: 1px solid var(--bs-border-color); border-radius: .85rem; box-shadow: none; overflow: hidden; background: var(--bs-body-bg); transition: border-color .15s, box-shadow .15s; }
            .mp-setor:hover { border-color: var(--bs-secondary-border-subtle, var(--bs-border-color)); }
            .mp-setor:has(.mp-check:checked) { border-color: rgba(var(--bs-primary-rgb), .35); }
            .mp-setor .card-header { cursor: pointer; background: transparent; border-bottom: 0; padding: .65rem .9rem; }
            .mp-setor:not(.collapsed-card) .card-header { border-bottom: 1px solid var(--bs-border-color); }
            .mp-setor .card-title { font-size: .95rem; display: flex; align-items: center; gap: .65rem; margin: 0; }
            .mp-setor-desc { font-size: .8rem; font-weight: 400; }
            .mp-icone { display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: .6rem; background: var(--bs-primary-bg-subtle); color: var(--bs-primary-text-emphasis); font-size: .85rem; flex: none; }

            .mp-contador { font-size: .72rem; font-weight: 600; min-width: 52px; text-align: center; padding: .25rem .6rem; border-radius: 999px; background: var(--bs-secondary-bg); color: var(--bs-secondary-color); }
            .mp-contador.is-ativo { background: var(--bs-primary-bg-subtle); color: var(--bs-primary-text-emphasis); }
            .mp-btn { border-radius: 999px; font-size: .72rem; font-weight: 600; padding: .2rem .7rem; border: 1px solid var(--bs-border-color); background: transparent; color: var(--bs-secondary-color); line-height: 1.4; }
            .mp-btn:hover { background: var(--bs-tertiary-bg); color: var(--bs-body-color); }
            .mp-btn-tudo { background: var(--bs-success-bg-subtle); border-color: var(--bs-success-border-subtle); color: var(--bs-success-text-emphasis); }
            .mp-btn-tudo:hover { background: var(--bs-success-border-subtle); color: var(--bs-success-text-emphasis); }

            .mp-tabela { --bs-table-bg: transparent; }
            .mp-tabela thead th { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .7rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; border-bottom: 1px solid var(--bs-border-color); }
            .mp-tabela th, .mp-tabela td { vertical-align: middle; padding: .5rem .75rem; }
            .mp-tabela tbody td { border-color: var(--bs-border-color-translucent); }
            .mp-tabela th.mp-acao, .mp-tabela td.mp-acao { width: 90px; text-align: center; }
            .mp-tabela td.mp-tudo { width: 70px; text-align: center; }
            .mp-tabela .form-check { display: inline-block; min-height: 0; margin: 0; padding-left: 0; }
            .mp-tabela .form-check .form-check-input { float: none; margin: 0; cursor: pointer; width: 1.1rem; height: 1.1rem; border-radius: .35rem; }
            .mp-herdada .form-check-input:checked { background-color: var(--bs-secondary-color); border-color: var(--bs-secondary-color); opacity: .75; }
            .mp-tudo .btn-link { color: var(--bs-secondary-color); }
            .mp-tudo .btn-link:hover { color: var(--bs-primary); }
            .mp-indisponivel { color: var(--bs-border-color); }
            .mp-linha-oculta { display: none; }
        </style>
    @endpush
@endonce

<div class="mp" id="{{ $uid }}" data-name="{{ $name }}">
    <div class="d-flex flex-wrap align-items-center mb-2" style="gap: .5rem;">
        <input type="search" class="form-control form-control-sm mp-busca" placeholder="Buscar módulo (ex.: notícias, contratos)...">
        <button type="button" class="btn btn-sm mp-toolbar-btn" data-mp="expandir"><i class="fas fa-expand-alt me-1"></i> Abrir todos</button>
        <button type="button" class="btn btn-sm mp-toolbar-btn" data-mp="recolher"><i class="fas fa-compress-alt me-1"></i> Recolher</button>
        <small class="text-muted ms-auto">
            Marcar <strong>Criar</strong>, <strong>Editar</strong> ou <strong>Excluir</strong> marca <strong>Ver</strong> automaticamente.
        </small>
    </div>

    @if ($herdadas)
        <div class="small text-muted mb-2">
            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">&nbsp;&nbsp;</span> Já concedida por um grupo do usuário.
        </div>
    @endif

    @foreach ($setores as $chave => $setor)
        @php
            $total = 0;
            $marcadasSetor = 0;
            foreach ($setor['modulos'] as $recursoSetor => $moduloSetor) {
                foreach ($moduloSetor['acoes'] as $acaoSetor) {
                    $total++;
                    $nomeSetor = "{$recursoSetor}.{$acaoSetor}";
                    $marcadasSetor += (isset($selecionadas[$nomeSetor]) || isset($herdadas[$nomeSetor])) ? 1 : 0;
                }
            }
            $aberto = $expandido || $marcadasSetor > 0;
        @endphp
        <div class="card mp-setor mb-2 {{ $aberto ? '' : 'collapsed-card' }}" data-setor="{{ $chave }}">
            <div class="card-header py-2 mp-setor-header">
                <h3 class="card-title">
                    <span class="mp-icone"><i class="{{ $setor['icone'] }}"></i></span>
                    <span><strong>{{ $setor['nome'] }}</strong>
                    <span class="mp-setor-desc text-muted d-none d-md-inline ms-2">{{ $setor['descricao'] }}</span></span>
                </h3>
                <div class="card-tools d-flex align-items-center" style="gap: .35rem;">
                    <span class="mp-contador {{ $marcadasSetor ? 'is-ativo' : '' }}" data-total="{{ $total }}">{{ $marcadasSetor }}/{{ $total }}</span>
                    <button type="button" class="mp-btn mp-btn-tudo" data-mp="setor-tudo" title="Acesso completo ao setor">Tudo</button>
                    <button type="button" class="mp-btn" data-mp="setor-nada" title="Remover acesso ao setor">Nada</button>
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Recolher/expandir"><i data-lte-icon="expand" class="bi bi-plus-lg"></i><i data-lte-icon="collapse" class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-hover mb-0 mp-tabela">
                    <thead>
                        <tr>
                            <th>Módulo</th>
                            @foreach ($acoes as $acao => $rotulo)
                                <th class="mp-acao">{{ $rotulo }}</th>
                            @endforeach
                            <th class="text-center">Todas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($setor['modulos'] as $recurso => $modulo)
                            <tr data-modulo="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($modulo['nome'] . ' ' . $recurso)) }}">
                                <td>{{ $modulo['nome'] }}</td>
                                @foreach ($acoes as $acao => $rotulo)
                                    @php $permissao = "{$recurso}.{$acao}"; $id = "{$uid}-{$recurso}-{$acao}"; @endphp
                                    <td class="mp-acao">
                                        @if (in_array($acao, $modulo['acoes'], true))
                                            @if (isset($herdadas[$permissao]))
                                                <div class="form-check mp-herdada" title="Já concedida por um grupo">
                                                    <input type="checkbox" class="form-check-input" id="{{ $id }}" checked disabled data-acao="{{ $acao }}" data-herdada="1">
                                                    <label class="form-check-label" for="{{ $id }}"></label>
                                                </div>
                                            @else
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input mp-check" id="{{ $id }}"
                                                           name="{{ $name }}[]" value="{{ $permissao }}" data-acao="{{ $acao }}"
                                                           @checked(isset($selecionadas[$permissao]))>
                                                    <label class="form-check-label" for="{{ $id }}" title="{{ $modulo['nome'] }} › {{ $rotulo }}"></label>
                                                </div>
                                            @endif
                                        @else
                                            <span class="mp-indisponivel" title="Este módulo não tem essa ação">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="mp-tudo">
                                    <button type="button" class="btn btn-xs btn-link p-0" data-mp="linha" title="Marcar/desmarcar todas as ações deste módulo">
                                        <i class="far fa-check-square"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>

@once
    @push('js')
        <script>
            (function () {
                function alternarCard(card) {
                    card.querySelector('[data-lte-toggle="card-collapse"]')?.click();
                }

                function atualizarContador(setor) {
                    const contador = setor.querySelector('.mp-contador');
                    const marcadas = setor.querySelectorAll('.mp-check:checked, input[data-herdada]').length;
                    contador.textContent = marcadas + '/' + contador.dataset.total;
                    contador.classList.toggle('is-ativo', marcadas > 0);
                }

                function aplicarDependencias(check) {
                    const linha = check.closest('tr');
                    const ver = linha.querySelector('.mp-check[data-acao="ver"]:not(:disabled)');
                    if (check.dataset.acao !== 'ver' && check.checked && ver) {
                        ver.checked = true;
                    }
                    if (check.dataset.acao === 'ver' && !check.checked) {
                        linha.querySelectorAll('.mp-check:not(:disabled)').forEach(c => { c.checked = false; });
                    }
                }

                function marcar(checks, valor) {
                    checks.forEach(c => { c.checked = valor; });
                }

                document.addEventListener('change', function (e) {
                    if (!e.target.classList.contains('mp-check')) return;
                    aplicarDependencias(e.target);
                    atualizarContador(e.target.closest('.mp-setor'));
                });

                document.addEventListener('click', function (e) {
                    const cabecalho = e.target.closest('.mp-setor-header');
                    if (cabecalho && !e.target.closest('button')) {
                        alternarCard(cabecalho.closest('.mp-setor'));
                        return;
                    }

                    const botao = e.target.closest('[data-mp]');
                    if (!botao || !botao.closest('.mp')) return;
                    const raiz = botao.closest('.mp');
                    const setor = botao.closest('.mp-setor');

                    switch (botao.dataset.mp) {
                        case 'setor-tudo':
                        case 'setor-nada':
                            e.stopPropagation();
                            marcar(setor.querySelectorAll('.mp-check:not(:disabled)'), botao.dataset.mp === 'setor-tudo');
                            atualizarContador(setor);
                            break;
                        case 'linha': {
                            const checks = botao.closest('tr').querySelectorAll('.mp-check:not(:disabled)');
                            const todas = Array.from(checks).every(c => c.checked);
                            marcar(checks, !todas);
                            atualizarContador(setor);
                            break;
                        }
                        case 'expandir':
                        case 'recolher':
                            raiz.querySelectorAll('.mp-setor').forEach(card => {
                                const fechado = card.classList.contains('collapsed-card');
                                if ((botao.dataset.mp === 'expandir') === fechado) {
                                    alternarCard(card);
                                }
                            });
                            break;
                    }
                });

                document.addEventListener('input', function (e) {
                    if (!e.target.classList.contains('mp-busca')) return;
                    const termo = e.target.value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
                    e.target.closest('.mp').querySelectorAll('.mp-setor').forEach(card => {
                        let algum = false;
                        card.querySelectorAll('tbody tr').forEach(tr => {
                            const ok = !termo || tr.dataset.modulo.includes(termo);
                            tr.classList.toggle('mp-linha-oculta', !ok);
                            algum = algum || ok;
                        });
                        card.style.display = algum ? '' : 'none';
                        if (termo && algum && card.classList.contains('collapsed-card')) {
                            alternarCard(card);
                        }
                    });
                });
            })();
        </script>
    @endpush
@endonce
