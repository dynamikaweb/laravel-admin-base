<?php

namespace DynamikaSolucoesWeb\AdminBase\Support;

use DynamikaSolucoesWeb\AdminBase\Contracts\AutorDaAcao;
use Illuminate\Support\Facades\Auth;

class UsuarioConectado implements AutorDaAcao
{
    public function nome(): string
    {
        return (string) Auth::user()?->name;
    }
}
