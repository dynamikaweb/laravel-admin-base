<?php

namespace DynamikaSolucoesWeb\AdminBase;

use DynamikaSolucoesWeb\AdminBase\Contracts\AutorDaAcao;
use DynamikaSolucoesWeb\AdminBase\Contracts\PreparaArquivo;
use DynamikaSolucoesWeb\AdminBase\Livewire\LixeiraTable;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\ArquivoSemPreparo;
use DynamikaSolucoesWeb\AdminBase\Support\UsuarioConectado;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AdminBaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/lixeira.php', 'lixeira');
        $this->app->bindIf(AutorDaAcao::class, UsuarioConectado::class);
        $this->app->bindIf(PreparaArquivo::class, ArquivoSemPreparo::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving('view', fn ($view) => $view->addLocation(__DIR__ . '/../resources/views'));

        Livewire::component('lixeira-table', LixeiraTable::class);
    }
}
