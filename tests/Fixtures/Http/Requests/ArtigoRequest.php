<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ArtigoRequest extends FormRequest
{
    public function rules(): array
    {
        return ['nome' => 'required|string'];
    }
}
