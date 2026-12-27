<?php

namespace DynamikaSolucoesWeb\AdminBase\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

interface AutorizaArquivos
{
    public function podeVer(?Authenticatable $usuario, Model $dono, ?string $colecao = null): bool;

    public function podeEnviar(?Authenticatable $usuario, Model $dono, string $colecao): bool;

    public function podeAlterar(?Authenticatable $usuario, Media $arquivo): bool;
}
