@php
    $items = app('adminlte')->menu('sidebar');
    $sidebarTheme = config('adminlte.sidebar_theme', 'dark');
@endphp
<aside class="app-sidebar {{ config('adminlte.classes_sidebar', 'bg-body-secondary shadow') }}" @if ($sidebarTheme === 'dark') data-bs-theme="dark" @endif>
    <div class="sidebar-brand {{ config('adminlte.classes_brand') }}">
        <a href="{{ app(\DynamikaSolucoesWeb\AdminBase\Support\Menu\ContaDoTopo::class)->enderecoDoInicio() }}" class="brand-link">
            @if (config('adminlte.logo_img'))
                <img src="{{ \DynamikaSolucoesWeb\AdminBase\Support\Menu\ImagemEmbutida::src(config('adminlte.logo_img')) }}" decoding="sync" alt="{{ config('adminlte.logo_img_alt', 'Logo') }}"
                     class="{{ config('adminlte.logo_img_class', 'brand-image opacity-75 shadow') }}">
            @endif
            @if (config('adminlte.logo_img_mini'))
                <img src="{{ \DynamikaSolucoesWeb\AdminBase\Support\Menu\ImagemEmbutida::src(config('adminlte.logo_img_mini')) }}" decoding="sync" alt="" class="brand-image brand-image-mini">
            @endif
            @if (config('adminlte.logo'))
                <span class="brand-text {{ config('adminlte.classes_brand_text', 'fw-light') }}" title="{{ config('adminlte.logo') }}">{{ config('adminlte.logo') }}</span>
            @endif
        </a>
    </div>

    <div class="sidebar-wrapper" data-overlayscrollbars-initialize>
        <nav class="mt-2" aria-label="Menu principal">
            <ul class="nav sidebar-menu flex-column {{ config('adminlte.classes_sidebar_nav') }}"
                data-lte-toggle="treeview" data-accordion="false" id="navigation">
                @foreach ($items as $item)
                    @include('adminlte::partials.menu-item', ['item' => $item])
                @endforeach
            </ul>
        </nav>
    </div>
</aside>
