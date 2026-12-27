<?php

namespace DynamikaSolucoesWeb\AdminBase\Database\Seeders;

use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use Illuminate\Database\Seeder;

class GruposPermissoesSeeder extends Seeder
{
    public function run(CatalogoPermissoes $catalogo): void
    {
        $resultado = $catalogo->sincronizar();
        $this->command?->info(sprintf('Permissões: %d no total (%d criadas).', $resultado['total'], count($resultado['criadas'])));

        foreach ($catalogo->criarGruposPadrao(redefinir: true) as $nome => $grupo) {
            $this->command?->info("Grupo \"{$nome}\": {$grupo['permissoes']} permissões.");
        }
    }
}
