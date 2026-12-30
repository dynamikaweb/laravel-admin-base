<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Arquivos;

use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class IconeDoArquivo
{
    public static function para(Media $arquivo): string
    {
        $mime = strtolower((string) $arquivo->mime_type);
        $extensao = strtolower(pathinfo($arquivo->file_name, PATHINFO_EXTENSION));

        return match (true) {
            str_contains($mime, 'pdf'), $extensao === 'pdf' => 'fa-file-pdf text-danger',
            str_contains($mime, 'word'), in_array($extensao, ['doc', 'docx'], true) => 'fa-file-word text-primary',
            Str::contains($mime, ['sheet', 'excel']), in_array($extensao, ['xls', 'xlsx', 'csv'], true) => 'fa-file-excel text-success',
            Str::contains($mime, ['zip', 'compressed']), in_array($extensao, ['zip', 'rar', '7z'], true) => 'fa-file-archive text-body-secondary',
            str_starts_with($mime, 'video') => 'fa-video text-info',
            str_starts_with($mime, 'audio') => 'fa-volume-up text-info',
            default => 'fa-file-alt text-body-secondary',
        };
    }
}
