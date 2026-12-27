@props(['name', 'columns', 'index', 'value' => []])

<tr class="mi-row">
    <td class="text-center align-middle" style="cursor: move; width: 30px;">
        <i class="fas fa-grip-lines text-muted"></i>
    </td>
    @foreach($columns as $col)
        @php
            $fieldName = "{$name}[{$index}][{$col['name']}]";
            $val = $value[$col['name']] ?? null;
            $type = $col['type'] ?? 'text';
            $id = "mi_field_{$name}_{$col['name']}_{$index}";

            $errorKey = "{$name}.{$index}.{$col['name']}";
            $hasError = $errors->has($errorKey);
        @endphp
        <td>
            @if($type === 'select2')
                <select name="{{ $fieldName }}" id="{{ $id }}" aria-label="{{ $col['title'] ?? $col['name'] }}" class="form-select {{ $hasError ? 'is-invalid' : '' }}" placeholder="{{ $col['options']['placeholder'] ?? '' }}">
                    <option value=""></option>
                    @foreach($col['options']['data'] ?? [] as $k => $v)
                        <option value="{{ $k }}" {{ $val == $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
                @if($hasError)
                    <span class="invalid-feedback d-block">
                        <strong>
                            {{ $errors->first($errorKey) }}
                        </strong>
                    </span>
                @endif
            @elseif($type === 'input')
                <x-admin.form.input :name="$fieldName" :id="$id" :value="$val" :aria-label="$col['title'] ?? $col['name']" />
            @elseif($type === 'checkbox')
                <div class="form-check text-center" style="margin-top: 10px;">
                    <input type="hidden" name="{{ $fieldName }}" value="0">
                    <input type="checkbox" name="{{ $fieldName }}" id="{{ $id }}" value="1" aria-label="{{ $col['title'] ?? $col['name'] }}" {{ $val ? 'checked' : '' }} class="form-check-input {{ $hasError ? 'is-invalid' : '' }}">
                    <label class="form-check-label" for="{{ $id }}"></label>
                </div>
            @endif
        </td>
    @endforeach
    <td class="text-center">
        <button type="button" class="btn btn-danger mi-remove" title="Remover linha" aria-label="Remover linha" style="margin-top: 5px;">
            <i class="fas fa-trash"></i>
        </button>
    </td>
</tr>