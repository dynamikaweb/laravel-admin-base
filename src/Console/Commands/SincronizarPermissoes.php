<?php

namespace DynamikaSolucoesWeb\AdminBase\Console\Commands;

use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use Illuminate\Console\Command;

class SincronizarPermissoes extends Command
{
    protected $signature = 'permissoes:sincronizar
        {--grupos : Cria os grupos padrão (um por setor) que ainda não existem}
        {--redefinir-grupos : Recria os grupos padrão e redefine as permissões deles (sobrescreve ajustes feitos na tela)}';

    protected $description = 'Cria/remove permissões do admin (setor > módulo > ação) a partir das rotas. Use --grupos para criar os grupos padrão.';

    public function handle(CatalogoPermissoes $catalogo): int
    {
        $resultado = $catalogo->sincronizar(fn (string $msg) => $this->line("  {$msg}"));

        $this->info(sprintf(
            '%d permissões no total · %d criadas · %d removidas',
            $resultado['total'],
            count($resultado['criadas']),
            count($resultado['removidas'])
        ));

        if ($this->option('grupos') || $this->option('redefinir-grupos')) {
            foreach ($catalogo->criarGruposPadrao($this->option('redefinir-grupos')) as $nome => $grupo) {
                $situacao = $grupo['criado'] ? 'criado' : ($this->option('redefinir-grupos') ? 'redefinido' : 'já existia, mantido');
                $this->line("  Grupo \"{$nome}\": {$situacao} ({$grupo['permissoes']} permissões do setor)");
            }
        } elseif (CatalogoPermissoes::classeDoGrupo()::where('guard_name', CatalogoPermissoes::GUARD)->doesntExist()) {
            $this->warn('Nenhum grupo de acesso cadastrado. Rode "php artisan permissoes:sincronizar --grupos" para criar os grupos padrão.');
        }

        return self::SUCCESS;
    }
}
