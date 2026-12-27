<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Menu;

class ImagemEmbutida
{
    private const int LIMITE = 40 * 1024;

    private const array TIPOS = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml'];

    public static function src(string $imagem): string
    {
        $caminho = rawurldecode((string) parse_url($imagem, PHP_URL_PATH));
        $tipo = self::TIPOS[strtolower(pathinfo($caminho, PATHINFO_EXTENSION))] ?? null;
        $arquivo = public_path(ltrim($caminho, '/'));

        if (! $tipo || str_contains($caminho, '..') || ! is_file($arquivo) || filesize($arquivo) > self::LIMITE) {
            return asset($imagem);
        }

        return "data:{$tipo};base64," . base64_encode(file_get_contents($arquivo));
    }
}
