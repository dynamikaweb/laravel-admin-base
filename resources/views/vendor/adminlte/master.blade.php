@php
    $bodyClasses = collect([
        config('adminlte.layout_fixed_sidebar') ? 'layout-fixed' : null,
        config('adminlte.layout_fixed_navbar') ? 'fixed-header' : null,
        config('adminlte.layout_fixed_footer') ? 'fixed-footer' : null,
        'sidebar-expand-' . config('adminlte.sidebar_breakpoint', 'lg'),
        config('adminlte.sidebar_mini') ? 'sidebar-mini' : null,
        config('adminlte.sidebar_collapse') ? 'sidebar-collapse' : null,
        'bg-body-tertiary',
        config('adminlte.classes_body'),
    ])->filter()->implode(' ');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="expect" href="#fim-da-pagina" blocking="render">

    <title>@hasSection('title')@yield('title')@else{{ config('adminlte.title') }}@endif</title>
    <link rel="shortcut icon" href="{{ asset(config('site.theme.favicon', 'favicon.ico')) }}">

    <script>
        (function () {
            var tema = 'light';
            try {
                tema = localStorage.getItem('lte-theme') || 'light';
                if (tema === 'auto') tema = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                if (!localStorage.getItem('lte-theme')) localStorage.setItem('lte-theme', 'light');
            } catch (e) {}
            document.documentElement.setAttribute('data-bs-theme', tema);
            document.documentElement.style.colorScheme = tema;
        })();
    </script>

    @foreach ([
        'node_modules/@fontsource-variable/inter/files/inter-latin-wght-normal.woff2',
        'node_modules/@fortawesome/fontawesome-free/webfonts/fa-solid-900.woff2',
        'node_modules/@fortawesome/fontawesome-free/webfonts/fa-regular-400.woff2',
        'node_modules/bootstrap-icons/font/fonts/bootstrap-icons.woff2',
    ] as $fonte)
        <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset($fonte) }}" as="font" type="font/woff2" crossorigin>
    @endforeach

    @vite(['resources/css/adminlte.css', 'resources/js/adminlte.js'])

    @include('adminlte::partials.theme-colors')

    @stack('css')
    @yield('css')
</head>
<body class="{{ $bodyClasses }}">
    <div class="app-wrapper">
        @include('adminlte::partials.navbar')
        @include('adminlte::partials.sidebar')

        <main class="app-main">
            @includeIf('admin.layouts.faixa')
            @hasSection('content_header')
                <div class="app-content-header {{ config('adminlte.classes_content_header') }}">
                    <div class="container-fluid">
                        @yield('content_header')
                    </div>
                </div>
            @endif

            <div class="app-content {{ config('adminlte.classes_content') }}">
                <div class="container-fluid">
                    @yield('content')
                </div>
            </div>
        </main>

        @include('adminlte::partials.footer')
    </div>

    <div id="fim-da-pagina" hidden></div>

    @stack('js')
    @yield('js')
</body>
</html>
