@props(['title', 'attribute', 'options', 'selected' => []])

<div class="card mb-4 mt-3">
    <div class="card-header">
        <h3 class="card-title">{{ $title }}</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-sm btn-outline-secondary marcar-todos" data-attribute="{{ $attribute }}">
                Marcar todos
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary desmarcar-todos" data-attribute="{{ $attribute }}">
                Desmarcar
            </button>
        </div>
    </div>
    <div class="card-body opcoes-em-colunas">
        @foreach ($options as $id => $label)
            <div class="form-check">
                <input type="checkbox" class="form-check-input multi-checkbox-{{ $attribute }}" id="check_{{ $attribute }}_{{ $id }}" name="{{ $attribute }}[]" value="{{ $id }}" @checked(in_array($id, (array) $selected))>
                <label class="form-check-label" for="check_{{ $attribute }}_{{ $id }}">{{ $label }}</label>
            </div>
        @endforeach
    </div>
</div>

@once
    @push('css')
        <style>
            .opcoes-em-colunas { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(15rem, 100%), 1fr)); gap: .35rem 1.25rem; }
        </style>
    @endpush
@endonce

@push('js')
<script>
    if (!window.multiCheckboxIniciado) {
        window.multiCheckboxIniciado = true;

        document.addEventListener('click', function(e) {
            const botao = e.target.closest('.marcar-todos, .desmarcar-todos');
            if (!botao) return;

            const marcar = botao.classList.contains('marcar-todos');
            let attr = botao.dataset.attribute;
            document.querySelectorAll(`.multi-checkbox-${attr}`).forEach(function(checkbox) {
                checkbox.checked = marcar;
                checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    }
</script>
@endpush
