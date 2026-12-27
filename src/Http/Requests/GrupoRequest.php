<?php

namespace DynamikaSolucoesWeb\AdminBase\Http\Requests;

use DynamikaSolucoesWeb\AdminBase\Services\GrupoService;
use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tabelas = config('permission.table_names');

        return [
            'name' => ['required', 'string', 'max:125', Rule::unique($tabelas['roles'], 'name')->ignore($this->route('grupo'))],
            'descricao' => ['nullable', 'string', 'max:500'],
            'permissoes' => ['required', 'array', 'min:1'],
            'permissoes.*' => ['string', Rule::exists($tabelas['permissions'], 'name')],
        ];
    }

    public function after(GrupoService $grupos): array
    {
        return [
            function (Validator $validator) use ($grupos) {
                if ($motivo = $this->motivoDaRecusa($grupos)) {
                    $validator->errors()->add('permissoes', $motivo);
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nome',
            'descricao' => 'Descrição',
            'permissoes' => 'Permissões',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute deve ser preenchido.',
            'permissoes.required' => 'Marque pelo menos uma permissão para o grupo.',
            'permissoes.*.exists' => 'Uma das permissões marcadas não existe mais. Recarregue a página.',
        ];
    }

    private function motivoDaRecusa(GrupoService $grupos): ?string
    {
        $autor = $this->user();
        $grupo = $this->route('grupo') ? CatalogoPermissoes::classeDoGrupo()::with('permissions:id,name')->find($this->route('grupo')) : null;

        if ($grupo && ($motivo = $grupos->impedimento($grupo, $autor, 'alterar'))) {
            return $motivo;
        }

        return $grupos->faltamAoAutor($autor, array_filter((array) $this->input('permissoes', []), is_string(...)))
            ? 'Você não pode conceder permissões que você não possui.'
            : null;
    }
}
