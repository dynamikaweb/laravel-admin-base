<?php

namespace DynamikaSolucoesWeb\AdminBase\Enums;

enum Colecao: string
{
    case IMAGENS = 'imagens';
    case DOCUMENTOS = 'documentos';
    case AUDIOS = 'audios';
    case VIDEOS = 'videos';

    /** @return 'image'|'audio'|'video'|'file' */
    public static function tipoDe(?string $colecao): string
    {
        return match (self::tryFrom((string) $colecao)) {
            self::IMAGENS => 'image',
            self::AUDIOS => 'audio',
            self::VIDEOS => 'video',
            default => 'file',
        };
    }

    public static function aceitaNoNavegador(?string $colecao): string
    {
        $tipo = self::tipoDe($colecao);

        return ($tipo === 'file' ? 'application' : $tipo) . '/*';
    }

    /** @return list<string> */
    public static function extensoes(?string $colecao): array
    {
        return explode(',', str_replace(' ', '', (string) config('uploads.extensions.' . self::tipoDe($colecao))));
    }
}
