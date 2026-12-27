<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Formulario;

use Illuminate\Support\ViewErrorBag;

class Campo
{
    public static function chaveDeErro(string $nome): string
    {
        $chave = preg_replace('/\[\]$/', '', $nome);

        return preg_replace('/\[([^\]]+)\]/', '.$1', $chave);
    }

    public static function erro(?ViewErrorBag $erros, string $nome, ?string $chave = null): ?string
    {
        $chave ??= static::chaveDeErro($nome);

        return $erros?->first($chave) ?: null;
    }

    public static function classeGrupo(?string $extra): string
    {
        return trim('mb-3 ' . ($extra ?? ''));
    }

    public static function classeInputGroup(?string $tamanho, ?string $extra = null): string
    {
        return trim('input-group ' . (in_array($tamanho, ['sm', 'lg'], true) ? "input-group-{$tamanho} " : '') . ($extra ?? ''));
    }

    public static function formatoFlatpickr(string $formato): array
    {
        $mapa = ['YYYY' => 'Y', 'YY' => 'y', 'MM' => 'm', 'DD' => 'd', 'HH' => 'H', 'hh' => 'h', 'mm' => 'i', 'ss' => 'S', 'A' => 'K'];
        $convertido = strtr($formato, $mapa);
        $temData = (bool) preg_match('/[dmYy]/', $convertido);
        $temHora = (bool) preg_match('/[HhiS]/', $convertido);

        return array_filter([
            'dateFormat' => $convertido,
            'enableTime' => $temHora,
            'noCalendar' => $temHora && ! $temData,
            'time_24hr' => true,
            'enableSeconds' => str_contains($convertido, 'S'),
        ], fn ($v) => $v !== false);
    }
}
