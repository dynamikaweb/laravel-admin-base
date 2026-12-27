@php
    $busca = app(\DynamikaSolucoesWeb\AdminBase\Support\Menu\BuscaDoTopo::class);
    $direita = app('adminlte')->menu('navbar-right');
    $configuracoes = collect($direita)->firstWhere('key', 'configuracoes');
    $textoVisivel = 'd-none d-' . config('adminlte.topnav_texto_desde', 'md') . '-inline';
    $direita = array_filter($direita, fn ($item) => ($item['key'] ?? null) !== 'configuracoes');
@endphp
<nav aria-label="Barra superior" class="app-header {{ config('adminlte.classes_topnav', 'navbar-expand bg-body') }} navbar" @if (config('adminlte.topnav_theme')) data-bs-theme="{{ config('adminlte.topnav_theme') }}" @endif>
    <div class="{{ config('adminlte.classes_topnav_container', 'container-fluid') }}">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Recolher menu lateral">
                    <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
                </a>
            </li>
            <li class="nav-item d-flex align-items-center me-lg-2">
                <button type="button" data-adminlte-search
                        class="adminlte-search-trigger btn btn-sm d-flex align-items-center gap-2 text-body-secondary">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span class="d-none d-lg-inline">{{ $busca->rotulo() }}</span>
                    <span class="visually-hidden d-lg-none">{{ $busca->rotulo() }}</span>
                    <kbd class="d-none d-lg-inline ms-auto">Ctrl K</kbd>
                </button>
            </li>
        </ul>

        <ul class="navbar-nav ms-auto align-items-center">

            @foreach ($direita as $item)
                @if (($item['key'] ?? null) === 'navbar_notifications')
                    @php $notificacoes = $item['submenu'] ?? []; @endphp
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notificações">
                            <i class="bi bi-bell-fill" aria-hidden="true"></i>
                            @if (! empty($item['label']))
                                <span class="navbar-badge badge text-bg-{{ $item['label_color'] ?? 'danger' }}">{{ $item['label'] }}</span>
                            @endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                            <span class="dropdown-item dropdown-header">
                                {{ $item['label'] ? $item['label'] . ' ' . ($item['label'] == 1 ? 'notificação' : 'notificações') : 'Nenhuma notificação' }}
                            </span>
                            @foreach ($notificacoes as $sub)
                                <div class="dropdown-divider"></div>
                                <a href="{{ $sub['href'] ?? $sub['url'] ?? '#' }}" class="dropdown-item text-wrap">
                                    <i class="{{ $sub['icon'] ?? 'fas fa-circle' }} me-2 text-{{ $sub['icon_color'] ?? 'secondary' }}" aria-hidden="true"></i>{{ $sub['text'] }}
                                </a>
                            @endforeach
                        </div>
                    </li>
                @elseif (! empty($item['submenu']))
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link" data-bs-toggle="dropdown" aria-expanded="false" title="{{ $item['text'] }}">
                            <i class="{{ $item['icon'] ?? 'fas fa-bars' }}" aria-hidden="true"></i>
                            <span class="{{ $textoVisivel }} ms-1">{{ $item['text'] }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @foreach ($item['submenu'] as $sub)
                                <li>
                                    <a class="dropdown-item {{ $sub['class'] ?? '' }}" href="{{ $sub['href'] ?? '#' }}" @isset($sub['title']) title="{{ $sub['title'] }}" @endisset>
                                        <i class="{{ $sub['icon'] ?? 'far fa-circle' }} me-2 text-body-secondary" aria-hidden="true"></i>{{ $sub['text'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link" href="{{ $item['href'] ?? '#' }}" @isset($item['target']) target="{{ $item['target'] }}" rel="noopener" @endisset
                           title="{{ $item['text'] ?: 'Ver o site' }}">
                            <i class="{{ $item['icon'] ?? 'fas fa-link' }}" aria-hidden="true"></i>
                            @if ($item['text']) <span class="{{ $textoVisivel }} ms-1">{{ $item['text'] }}</span> @endif
                        </a>
                    </li>
                @endif
            @endforeach

            <li class="nav-item d-none d-md-block">
                <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Tela cheia" title="Tela cheia">
                    <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none" aria-hidden="true"></i>
                </a>
            </li>

            @if (config('adminlte.color_mode_toggle', true))
                @include('adminlte::partials.color-mode')
            @endif

            @if (! empty($configuracoes['submenu']))
                <li class="nav-item">
                    <a class="nav-link" href="#" role="button" data-bs-toggle="offcanvas" data-bs-target="#painel-configuracoes"
                       aria-controls="painel-configuracoes" aria-label="Configurações" title="Configurações">
                        <i class="bi bi-gear" aria-hidden="true"></i>
                        <span class="d-none d-xl-inline ms-1">Configurações</span>
                    </a>
                </li>
            @endif

            @if (config('adminlte.usermenu_enabled', true))
                @include('adminlte::partials.usermenu')
            @endif
        </ul>
    </div>
</nav>

@if (! empty($configuracoes['submenu']))
    <div class="offcanvas offcanvas-end painel-configuracoes" tabindex="-1" id="painel-configuracoes" aria-labelledby="painel-configuracoes-titulo">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title" id="painel-configuracoes-titulo">
                Configurações
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
        </div>
        <div class="offcanvas-body p-2">
            <nav class="nav flex-column">
                @foreach ($configuracoes['submenu'] as $sub)
                    @if (($sub['grupo'] ?? null) !== ($grupoAtual ?? null))
                        @php $grupoAtual = $sub['grupo'] ?? null; @endphp
                        <div class="painel-configuracoes-grupo">{{ $grupoAtual }}</div>
                    @endif
                    <a class="nav-link d-flex align-items-center gap-3 rounded px-3 py-2 {{ ! empty($sub['active']) ? 'active' : '' }} {{ $sub['class'] ?? '' }}"
                       href="{{ $sub['href'] ?? '#' }}" @isset($sub['title']) title="{{ $sub['title'] }}" @endisset>
                        <i class="{{ $sub['icon'] ?? 'far fa-fw fa-circle' }}" aria-hidden="true"></i>
                        <span>{{ $sub['text'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>
@endif

@include('adminlte::partials.command-palette')
