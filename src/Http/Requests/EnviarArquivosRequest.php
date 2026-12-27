<?php

namespace DynamikaSolucoesWeb\AdminBase\Http\Requests;

use DynamikaSolucoesWeb\AdminBase\Contracts\AutorizaArquivos;
use DynamikaSolucoesWeb\AdminBase\Enums\Colecao;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\DonoDeArquivos;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\LimiteDePixels;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class EnviarArquivosRequest extends FormRequest
{
    public function authorize(AutorizaArquivos $autorizacao): bool
    {
        $classe = (string) $this->input('model_type');
        $dono = DonoDeArquivos::classeValida($classe) ? $classe::find($this->input('model_id')) : null;

        return $dono && $autorizacao->podeEnviar($this->user(), $dono, (string) $this->input('collection'));
    }

    public function attributes(): array
    {
        return [
            'file_upload.*' => 'arquivo',
            'file_upload' => 'arquivos',
            'collection' => 'coleção',
        ];
    }

    public function rules(): array
    {
        $tipo = $this->tipo();

        return [
            'model_id' => 'required|integer',
            'model_type' => 'required|string',
            'collection' => ['required', 'string', Rule::in(array_column(Colecao::cases(), 'value'))],
            'file_upload' => 'required|array|max:' . config('uploads.max_files'),
            'file_upload.*' => [
                'required',
                ...($tipo === 'image' ? ['image', ...LimiteDePixels::regra()] : []),
                'mimes:' . config("uploads.extensions.{$tipo}"),
                'max:' . config("uploads.max_size.{$tipo}") * 1024,
            ],
        ];
    }

    public function messages(): array
    {
        $colecao = $this->input('collection');
        $extensoes = implode(', ', Colecao::extensoes($colecao));

        return [
            'file_upload.*.dimensions' => LimiteDePixels::mensagem(),
            'file_upload.required' => 'Você precisa selecionar pelo menos um arquivo.',
            'file_upload.max' => 'Você pode enviar no máximo ' . config('uploads.max_files') . ' arquivos por vez.',
            'collection.in' => 'A coleção selecionada é inválida.',
            'file_upload.*.image' => 'O arquivo deve ser uma imagem válida.',
            'file_upload.*.mimes' => "Para a coleção '{$colecao}', as extensões permitidas são: {$extensoes}.",
            'file_upload.*.max' => "O arquivo é muito grande. O limite para {$colecao} é de " . config("uploads.max_size.{$this->tipo()}") . 'mb.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        Log::error('Falha de Validação no Upload:', $validator->errors()->toArray());

        throw new HttpResponseException(response()->json(['error' => implode(' | ', $validator->errors()->all())], 422));
    }

    private function tipo(): string
    {
        return Colecao::tipoDe($this->input('collection'));
    }
}
