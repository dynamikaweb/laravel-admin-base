<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Menu;

use ColorlibHQ\AdminLte\Menu\Filters\FilterInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class FiltroMenuBloqueado implements FilterInterface
{
    protected const string ICONE = 'bi bi-lock';

    public function transform(array $item): ?array
    {
        return $this->aplicar($item, false);
    }

    /** @return array{classe: string, titulo: string, data?: array<string, string>}|null */
    protected function bloqueioDoSistema(array $item): ?array
    {
        return null;
    }

    private function aplicar(array $item, bool $paiBloqueado): array
    {
        $bloqueioDoSistema = $this->bloqueioDoSistema($item);
        $bloqueado = $paiBloqueado || (isset($item['can']) && ! $this->temPermissao($item['can']));
        unset($item['can']);

        if (! empty($item['submenu']) && is_array($item['submenu'])) {
            $item['submenu'] = array_map(fn (array $filho) => $this->aplicar($filho, $bloqueado || $bloqueioDoSistema !== null), $item['submenu']);
            $bloqueado = $bloqueado || ! in_array(false, array_map($this->trancado(...), $item['submenu']), true);
        }

        return match (true) {
            $bloqueioDoSistema !== null => $this->trancar($item, $bloqueioDoSistema['classe'], $bloqueioDoSistema['titulo'], $bloqueioDoSistema['data'] ?? []),
            $bloqueado => $this->trancar($item, 'menu-item-bloqueado', 'Acesso bloqueado (Sem permissão)'),
            default => $item,
        };
    }

    private function trancado(array $item): bool
    {
        return ! empty($item['trancado']);
    }

    private function trancar(array $item, string $classe, string $titulo, array $data = []): array
    {
        unset($item['route'], $item['href']);

        return [
            ...$item,
            'url' => '#',
            'icon' => static::ICONE,
            'icon_color' => 'secondary',
            'active' => false,
            'trancado' => true,
            'title' => $titulo,
            'data' => [...$item['data'] ?? [], ...$data],
            'class' => implode(' ', array_unique(array_filter([...explode(' ', $item['class'] ?? ''), $classe]))),
        ];
    }

    private function temPermissao(string|array $habilidades): bool
    {
        return Gate::forUser(Auth::guard('admin')->user())->any((array) $habilidades);
    }
}
