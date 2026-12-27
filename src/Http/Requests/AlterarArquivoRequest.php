<?php

namespace DynamikaSolucoesWeb\AdminBase\Http\Requests;

use DynamikaSolucoesWeb\AdminBase\Contracts\AutorizaArquivos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlterarArquivoRequest extends FormRequest
{
    private const array REGRA_DO_VALOR = [
        'legenda' => ['string', 'max:150'],
        'data_publicacao' => ['date'],
        'order_column' => ['integer', 'min:0'],
    ];

    public function authorize(AutorizaArquivos $autorizacao): bool
    {
        $midia = config('media-library.media_model')::find($this->input('id'));

        return $midia && $autorizacao->podeAlterar($this->user(), $midia);
    }

    public function attributes(): array
    {
        return ['id' => 'ID da Mídia', 'field' => 'Campo', 'value' => is_string($this->input('field')) ? $this->input('field') : 'Valor'];
    }

    public function rules(): array
    {
        $campo = $this->input('field');

        return [
            'id' => 'required|integer|exists:media,id',
            'field' => ['required', 'string', Rule::in(array_keys(self::REGRA_DO_VALOR))],
            'value' => ['required', ...(is_string($campo) ? self::REGRA_DO_VALOR[$campo] ?? [] : [])],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute deve ser preenchido.',
            'exists' => 'O :attribute informado não existe.',
            'in' => 'O campo :attribute não é válido.',
            'value.max' => 'O campo :attribute deve ter no máximo :max caracteres.',
            'value.integer' => 'O campo :attribute deve ser um número inteiro não negativo.',
            'value.min' => 'O campo :attribute deve ser um número inteiro não negativo.',
            'value.date' => 'O campo :attribute deve ser uma data válida no formato YYYY-MM-DD.',
        ];
    }
}
