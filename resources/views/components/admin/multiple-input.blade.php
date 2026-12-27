@props(['name', 'columns' => [], 'data' => [], 'min' => 1, 'max' => null, 'enviarVazio' => false])

<div id="mi-wrapper-{{ $name }}">
    @if ($enviarVazio)
        <input type="hidden" name="{{ $name }}" value="">
    @endif
    <table class="table table-bordered" id="table-{{ $name }}">
        <thead>
            <tr>
                <th style="width: 50px;"></th>
                @foreach($columns as $col)
                    <th>{!! $col['title'] ?? $col['name'] !!}</th>
                @endforeach
                <th style="width: 50px;">
                    <button type="button" class="btn btn-success btn-sm mi-add" title="Adicionar linha" aria-label="Adicionar linha" style="margin-top: 5px;">
                        <i class="fas fa-plus"></i>
                    </button>
                </th>
            </tr>
        </thead>
        <tbody class="mi-body">
            @forelse(old($name, $data) as $index => $row)
                <x-admin.multiple-input-row :name="$name" :columns="$columns" :index="$index" :value="$row" />
            @empty
                @for($i = 0; $i < $min; $i++)
                    <x-admin.multiple-input-row :name="$name" :columns="$columns" :index="$i" />
                @endfor
            @endforelse
        </tbody>
    </table>
    <script type="text/template" id="mi-template-{{ $name }}">
        <x-admin.multiple-input-row :name="$name" :columns="$columns" index="REPLACE_INDEX" />
    </script>
</div>

@once
    @push('css')
        <style>
            .mi-body td:first-child { cursor: grab; }
            .mi-body .sortable-ghost { opacity: .4; background: var(--bs-tertiary-bg); }
            .mi-body .ts-wrapper { min-width: 180px; }
        </style>
    @endpush
@endonce

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const wrapper = document.getElementById('mi-wrapper-{{ $name }}');
        const corpo = wrapper.querySelector('.mi-body');
        const nome = @json($name);
        const min = {{ (int) $min }};
        const max = {{ $max ? (int) $max : 'null' }};

        window.Sortable.create(corpo, {
            handle: 'td:first-child',
            animation: 150,
            onEnd: reindexar,
        });

        function reindexar() {
            corpo.querySelectorAll('tr').forEach(function (linha, indice) {
                linha.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (campo) {
                    campo.name = campo.name.replace(new RegExp('^' + nome + '\\[\\d+\\]'), nome + '[' + indice + ']');
                });
            });
        }

        function iniciarLinha(linha) {
            linha.querySelectorAll('select').forEach(function (select) {
                if (select.tomselect) return;
                new window.TomSelect(select, {
                    allowEmptyOption: true,
                    maxOptions: null,
                    placeholder: select.getAttribute('placeholder') || 'Selecione...',
                });
            });
        }

        corpo.querySelectorAll('tr').forEach(iniciarLinha);

        function atualizarBotaoAdicionar() {
            if (max !== null) {
                wrapper.querySelector('.mi-add').disabled = corpo.querySelectorAll('tr').length >= max;
            }
        }
        atualizarBotaoAdicionar();

        wrapper.querySelector('.mi-add').addEventListener('click', function () {
            const proximo = corpo.querySelectorAll('tr').length;
            if (max !== null && proximo >= max) return;

            const modelo = document.getElementById('mi-template-{{ $name }}').innerHTML.replace(/REPLACE_INDEX/g, proximo);
            const tbody = document.createElement('tbody');
            tbody.innerHTML = modelo.trim();
            const linha = tbody.firstElementChild;
            corpo.appendChild(linha);

            iniciarLinha(linha);
            window.iniciarComponentes?.(linha);
            atualizarBotaoAdicionar();
        });

        wrapper.addEventListener('click', function (evento) {
            const remover = evento.target.closest('.mi-remove');
            if (!remover || !wrapper.contains(remover)) return;
            if (corpo.querySelectorAll('tr').length > min) {
                remover.closest('tr').remove();
                reindexar();
                atualizarBotaoAdicionar();
            }
        });
    });
</script>
@endpush
