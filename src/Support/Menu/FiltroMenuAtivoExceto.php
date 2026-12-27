<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Menu;

use ColorlibHQ\AdminLte\Menu\Filters\FilterInterface;
use Illuminate\Support\Facades\Request;

class FiltroMenuAtivoExceto implements FilterInterface
{
    public function transform(array $item): ?array
    {
        if (isset($item['submenu'])) {
            $item['submenu'] = array_map(fn (array $filho) => $this->transform($filho), $item['submenu']);
        }

        if (! empty($item['active_exceto']) && Request::is(...(array) $item['active_exceto'])) {
            $item['active'] = false;
        }

        unset($item['active_exceto']);

        return $item;
    }
}
