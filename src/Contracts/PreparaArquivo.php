<?php

namespace DynamikaSolucoesWeb\AdminBase\Contracts;

use Illuminate\Database\Eloquent\Model;

interface PreparaArquivo
{
    public function preparar(mixed $arquivo, Model $dono, string $colecao): mixed;
}
