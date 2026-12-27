<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Arquivos;

class LimiteDePixels
{
    /** @return list<string> */
    public static function regra(): array
    {
        $limites = array_filter(['max_width' => self::largura(), 'max_height' => self::altura()]);

        return $limites ? ['dimensions:' . urldecode(http_build_query($limites, arg_separator: ','))] : [];
    }

    public static function mensagem(): string
    {
        $partes = array_filter([
            self::largura() ? self::largura() . ' pixels de largura' : null,
            self::altura() ? self::altura() . ' pixels de altura' : null,
        ]);

        return 'A imagem deve ter no máximo ' . implode(' e ', $partes) . '.';
    }

    private static function largura(): int
    {
        return (int) config('uploads.max_width.image');
    }

    private static function altura(): int
    {
        return (int) config('uploads.max_height.image');
    }
}
