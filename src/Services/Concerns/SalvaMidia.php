<?php

namespace DynamikaSolucoesWeb\AdminBase\Services\Concerns;

use DynamikaSolucoesWeb\AdminBase\Contracts\PreparaArquivo;
use DynamikaSolucoesWeb\Uploads\NomeArquivoMidia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait SalvaMidia
{
    protected function salvarMidia(Model $model, mixed $arquivo, string $colecao, array $propriedades = []): Media
    {
        assert($model instanceof HasMedia);

        $arquivo = app(PreparaArquivo::class)->preparar($arquivo, $model, $colecao);

        return NomeArquivoMidia::aplicar($model->addMedia($arquivo), $arquivo)
            ->withCustomProperties($propriedades)
            ->toMediaCollection($colecao);
    }
}
