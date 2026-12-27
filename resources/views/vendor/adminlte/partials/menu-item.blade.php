@php
    use ColorlibHQ\AdminLte\Menu\MenuItemHelper;

    $isHeader = MenuItemHelper::isHeader($item);
    $isSubmenu = MenuItemHelper::isSubmenu($item);
    $isActive = ! empty($item['active']);

    $cores = ['green' => 'success', 'gray' => 'secondary', 'grey' => 'secondary', 'red' => 'danger', 'yellow' => 'warning', 'blue' => 'primary', 'cyan' => 'info', 'teal' => 'info', 'orange' => 'warning'];
    $cor = isset($item['icon_color']) ? 'text-' . ($cores[$item['icon_color']] ?? $item['icon_color']) : '';
    $icone = $item['icon'] ?? 'far fa-fw fa-circle';

    $dataAttrs = collect($item['data'] ?? [])
        ->map(fn ($valor, $chave) => 'data-' . e($chave) . '="' . e($valor) . '"')
        ->implode(' ');
@endphp

@if ($isHeader)
    <li class="nav-header">{{ $item['header'] }}</li>
@elseif ($isSubmenu)
    <li class="nav-item {{ $isActive ? 'menu-open' : '' }} {{ $item['class'] ?? '' }}" {!! $dataAttrs !!}>
        <a href="#" class="nav-link {{ $isActive ? 'active' : '' }}" role="button" aria-expanded="{{ $isActive ? 'true' : 'false' }}"
           @isset($item['title']) title="{{ $item['title'] }}" @endisset>
            <i class="nav-icon {{ $icone }} {{ $cor }}" aria-hidden="true"></i>
            <p>
                {{ $item['text'] }}
                <i class="nav-arrow bi bi-chevron-right" aria-hidden="true"></i>
                @isset($item['label'])
                    <span class="nav-badge badge text-bg-{{ $item['label_color'] ?? 'primary' }} me-3">{{ $item['label'] }}</span>
                @endisset
            </p>
        </a>
        <ul class="nav nav-treeview">
            @foreach ($item['submenu'] as $child)
                @include('adminlte::partials.menu-item', ['item' => $child])
            @endforeach
        </ul>
    </li>
@else
    <li class="nav-item {{ $item['class'] ?? '' }}" {!! $dataAttrs !!}>
        <a href="{{ $item['href'] ?? '#' }}" class="nav-link {{ $isActive ? 'active' : '' }}"
           @isset($item['title']) title="{{ $item['title'] }}" @endisset
           @isset($item['target']) target="{{ $item['target'] }}" rel="noopener" @endisset>
            <i class="nav-icon {{ $icone }} {{ $cor }}" aria-hidden="true"></i>
            <p>
                {{ $item['text'] }}
                @isset($item['label'])
                    <span class="nav-badge badge text-bg-{{ $item['label_color'] ?? 'primary' }} me-3">{{ $item['label'] }}</span>
                @endisset
            </p>
        </a>
    </li>
@endif
