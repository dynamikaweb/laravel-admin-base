<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Menu;

class BuscaDoTopo
{
    public function rotulo(): string
    {
        return 'Ir para uma tela';
    }

    public function exemplo(): string
    {
        return 'Ir para… (ex.: usuários, grupos)';
    }

    public function enderecoDosRegistros(): ?string
    {
        return null;
    }
}
