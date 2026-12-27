<?php

namespace DynamikaSolucoesWeb\AdminBase;

use DynamikaSolucoesWeb\AdminBase\Console\Commands\SincronizarPermissoes;
use DynamikaSolucoesWeb\AdminBase\Contracts\AutorDaAcao;
use DynamikaSolucoesWeb\AdminBase\Contracts\PreparaArquivo;
use DynamikaSolucoesWeb\AdminBase\Livewire\GrupoTable;
use DynamikaSolucoesWeb\AdminBase\Livewire\LixeiraTable;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\ArquivoSemPreparo;
use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use DynamikaSolucoesWeb\AdminBase\Support\UsuarioConectado;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AdminBaseServiceProvider extends ServiceProvider
{
    private const string TELAS = __DIR__ . '/../resources/views';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/lixeira.php', 'lixeira');
        $this->telasDepoisDasDoSistema();
        $this->app->bindIf(AutorDaAcao::class, UsuarioConectado::class);
        $this->app->bindIf(PreparaArquivo::class, ArquivoSemPreparo::class);
        $this->app->scopedIf(CatalogoPermissoes::class);
    }

    public function boot(): void
    {
        Livewire::component('lixeira-table', LixeiraTable::class);
        Livewire::component('grupo-table', GrupoTable::class);
        $this->commands([SincronizarPermissoes::class]);
    }

    private function telasDepoisDasDoSistema(): void
    {
        $pastas = config('view.paths');

        if (! in_array(self::TELAS, $pastas, true)) {
            config(['view.paths' => [...$pastas, self::TELAS]]);
        }
    }
}
