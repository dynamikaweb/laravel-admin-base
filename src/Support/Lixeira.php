<?php

namespace DynamikaSolucoesWeb\AdminBase\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Lixeira
{
    public static function dias(): int
    {
        return (int) config('lixeira.dias');
    }

    public static function saiEm(CarbonInterface|string|null $excluidoEm): ?CarbonInterface
    {
        return $excluidoEm && self::dias() > 0 ? Carbon::parse($excluidoEm)->addDays(self::dias()) : null;
    }
}
