<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Support;

use DynamikaSolucoesWeb\AdminBase\Contracts\AutorizaArquivos;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PermissaoDeArquivos implements AutorizaArquivos
{
    public function podeVer(?Authenticatable $usuario, Model $dono, ?string $colecao = null): bool
    {
        return (bool) $usuario?->can('artigo.show');
    }

    public function podeEnviar(?Authenticatable $usuario, Model $dono, string $colecao): bool
    {
        return (bool) $usuario?->can('artigo.update');
    }

    public function podeAlterar(?Authenticatable $usuario, Media $arquivo): bool
    {
        return (bool) $usuario?->can('artigo.update');
    }
}
