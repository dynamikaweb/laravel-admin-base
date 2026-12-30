<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Arquivos;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final readonly class PaginaDeArquivos
{
    public const int POR_VEZ = 24;

    /** @param Collection<int, Media> $itens */
    private function __construct(public Collection $itens, public int $enviados, public int $encontrados, public int $mostrados)
    {
    }

    /** @param Collection<int, Media> $arquivos */
    public static function de(Collection $arquivos, string $busca = '', int $aPartir = 0, int $quantos = self::POR_VEZ): self
    {
        $encontrados = self::emOrdem($arquivos)->filter(fn (Media $arquivo) => self::combina($arquivo, $busca));
        $itens = $encontrados->slice($aPartir, $quantos ?: null);

        return new self($itens, $arquivos->count(), $encontrados->count(), min($aPartir + $itens->count(), $encontrados->count()));
    }

    /**
     * @param Collection<int, Media> $arquivos
     * @return Collection<int, Media>
     */
    public static function emOrdem(Collection $arquivos): Collection
    {
        return $arquivos->sortBy(fn (Media $arquivo) => [(int) $arquivo->order_column, $arquivo->id])->values();
    }

    public function temMais(): bool
    {
        return $this->mostrados < $this->encontrados;
    }

    private static function combina(Media $arquivo, string $busca): bool
    {
        $texto = $arquivo->file_name . ' ' . $arquivo->getCustomProperty('legenda');

        return collect(preg_split('/\s+/', self::simples($busca), flags: PREG_SPLIT_NO_EMPTY))
            ->every(fn (string $palavra) => str_contains(self::simples($texto), $palavra));
    }

    private static function simples(string $texto): string
    {
        return Str::lower(Str::ascii($texto));
    }
}
