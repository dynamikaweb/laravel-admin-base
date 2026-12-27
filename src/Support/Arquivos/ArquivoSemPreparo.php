<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Arquivos;

use DynamikaSolucoesWeb\AdminBase\Contracts\PreparaArquivo;
use Illuminate\Database\Eloquent\Model;

class ArquivoSemPreparo implements PreparaArquivo
{
    public function preparar(mixed $arquivo, Model $dono, string $colecao): mixed
    {
        return $arquivo;
    }
}
