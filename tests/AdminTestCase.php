<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests;

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ContatoController;
use App\Http\Controllers\Admin\GrupoController;
use App\Http\Controllers\Admin\InicioController;
use App\Http\Controllers\Admin\NoticiaController;
use App\Http\Controllers\Admin\RelatorioController;
use App\Models\Operador;
use ColorlibHQ\AdminLte\AdminLteServiceProvider;
use DynamikaSolucoesWeb\AdminBase\Http\Middleware\ExigeContaAtiva;
use DynamikaSolucoesWeb\AdminBase\Http\Middleware\ExigePermissao;
use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionServiceProvider;

abstract class AdminTestCase extends TestCase
{
    protected CatalogoPermissoes $catalogo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->criarTabelasDeAcesso();
        $this->catalogo = app(CatalogoPermissoes::class);
    }

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), PermissionServiceProvider::class, AdminLteServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set([
            'auth.defaults.guard' => 'admin',
            'auth.guards.admin' => ['driver' => 'session', 'provider' => 'operadores'],
            'auth.providers.operadores' => ['driver' => 'eloquent', 'model' => Operador::class],
            'permissoes' => require __DIR__ . '/Fixtures/config/permissoes.php',
        ]);
    }

    protected function definirPermissoes(): void
    {
        Gate::before(fn (Operador $operador, string $habilidade) => $operador->is_admin ?: app(CatalogoPermissoes::class)->autorizar($operador, $habilidade));
    }

    protected function defineRoutes($router): void
    {
        Route::middleware(['web', ExigeContaAtiva::class, ExigePermissao::class])->prefix('admin')->name('admin.')->group(function () {
            Route::get('inicio', [InicioController::class, 'index'])->name('dashboard');
            Route::get('noticias/{id}/publicar', [NoticiaController::class, 'publicar'])->name('noticias.publicar');
            Route::resource('noticias', NoticiaController::class)->except('show');
            Route::resource('grupos', GrupoController::class)->except('show');
            Route::get('relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
            Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
            Route::get('mensagens', [ContatoController::class, 'index'])->name('mensagens.index');
            Route::get('sem-controller', fn () => 'aberta')->name('sem-controller');
            Route::get('minha-conta', fn () => '')->name('minha-conta.edit');
        });
        Route::get('entrar', fn () => 'entrar')->middleware('web')->name('login');
        Route::post('sair', fn () => '')->middleware('web')->name('logout');
    }

    protected function operador(string ...$permissoes): Operador
    {
        $this->catalogo->sincronizar();
        $operador = Operador::create(['name' => 'Maria Souza', 'email' => 'maria@exemplo.gov.br', 'is_admin' => false, 'ativo' => true]);
        $operador->givePermissionTo($permissoes);
        $this->actingAs($operador, 'admin');

        return $operador;
    }

    protected function administrador(): Operador
    {
        $operador = Operador::create(['name' => 'Ana', 'email' => 'ana@exemplo.gov.br', 'is_admin' => true, 'ativo' => true]);
        $this->actingAs($operador, 'admin');

        return $operador;
    }

    protected function grupo(string $nome, string ...$permissoes): Role
    {
        $this->catalogo->sincronizar();

        return CatalogoPermissoes::classeDoGrupo()::create(['name' => $nome, 'guard_name' => 'admin'])->givePermissionTo($permissoes);
    }

    private function criarTabelasDeAcesso(): void
    {
        (include dirname((new \ReflectionClass(PermissionServiceProvider::class))->getFileName(), 2) . '/database/migrations/create_permission_tables.php.stub')->up();
        Schema::table('roles', fn (Blueprint $tabela) => $tabela->string('descricao', 500)->nullable());
        Schema::create('operadores', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('name');
            $tabela->string('email');
            $tabela->boolean('is_admin');
            $tabela->boolean('ativo');
            $tabela->rememberToken();
        });
    }
}
