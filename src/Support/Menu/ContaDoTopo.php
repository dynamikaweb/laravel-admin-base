<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Menu;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ContaDoTopo
{
    public function usuario(): ?User
    {
        return Auth::guard('admin')->user();
    }

    public function nome(): string
    {
        return trim((string) $this->usuario()?->name);
    }

    public function primeiroNome(): string
    {
        return Str::before($this->nome(), ' ');
    }

    public function iniciais(): string
    {
        $partes = explode(' ', $this->nome());
        $ultima = count($partes) > 1 ? end($partes) : '';

        return Str::upper(Str::substr($partes[0], 0, 1) . Str::substr($ultima, 0, 1));
    }

    public function enderecoDoInicio(): string
    {
        return route('admin.dashboard');
    }

    public function enderecoDosDados(): string
    {
        return route('admin.minha-conta.edit');
    }

    public function enderecoDeSaida(): string
    {
        return route('logout');
    }
}
