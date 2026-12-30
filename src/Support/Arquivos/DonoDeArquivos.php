<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Arquivos;

use Illuminate\Database\Eloquent\Model;
use ReflectionClass;
use Spatie\MediaLibrary\HasMedia;

class DonoDeArquivos
{
    private const string NAMESPACE_DOS_MODELS = 'App\\Models\\';

    public static function classeValida(string $classe): bool
    {
        return str_starts_with($classe, self::NAMESPACE_DOS_MODELS)
            && class_exists($classe)
            && is_subclass_of($classe, Model::class)
            && is_subclass_of($classe, HasMedia::class)
            && ! (new ReflectionClass($classe))->isAbstract();
    }

    public static function daTela(?string $classe): string
    {
        return str_replace('--', '\\', (string) $classe);
    }

    public static function paraTela(Model|string $dono): string
    {
        return str_replace('\\', '--', is_string($dono) ? $dono : $dono::class);
    }
}
