<?php

namespace DynamikaSolucoesWeb\AdminBase\Models\Concerns;

use DynamikaSolucoesWeb\AdminBase\Enums\Colecao;

trait ColecoesDeMidia
{
    public const string COLLECTION_IMAGES = Colecao::IMAGENS->value;
    public const string COLLECTION_DOCS = Colecao::DOCUMENTOS->value;
    public const string COLLECTION_AUDIOS = Colecao::AUDIOS->value;
    public const string COLLECTION_VIDEOS = Colecao::VIDEOS->value;
    public const string COLLECTION_ANEXO = 'anexo';
    public const string COLLECTION_FOTO = 'foto';
}
