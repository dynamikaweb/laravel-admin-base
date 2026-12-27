<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests;

use App\Models\Artigo;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use DynamikaSolucoesWeb\AdminBase\AdminBaseServiceProvider;
use DynamikaSolucoesWeb\AdminBase\Contracts\AutorizaArquivos;
use DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Http\Controllers\ArquivoController;
use DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Http\Controllers\ArtigoController;
use DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Support\PermissaoDeArquivos;
use DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Support\Pessoa;
use DynamikaSolucoesWeb\Uploads\UploadsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;
use Rappasoft\LaravelLivewireTables\LaravelLivewireTablesServiceProvider;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

abstract class TestCase extends Testbench
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->definirPermissoes();
        $this->criarTabelas();
    }

    protected function definirPermissoes(): void
    {
        Gate::before(fn (Pessoa $pessoa, string $habilidade) => $pessoa->is_admin || in_array($habilidade, $pessoa->permissoes ?? [], true));
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            LaravelLivewireTablesServiceProvider::class,
            ActivitylogServiceProvider::class,
            MediaLibraryServiceProvider::class,
            UploadsServiceProvider::class,
            AdminBaseServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:' . base64_encode(str_repeat('k', 32)),
            'database.default' => 'testing',
            'database.connections.testing.foreign_key_constraints' => true,
            'cache.default' => 'array',
            'session.driver' => 'array',
            'livewire-tables.theme' => 'bootstrap-5',
            'activitylog.table_name' => 'logs',
            'media-library.image_driver' => 'gd',
            'view.paths' => [__DIR__ . '/Fixtures/views', ...$app['config']['view.paths']],
        ]);
        $app->bind(AutorizaArquivos::class, PermissaoDeArquivos::class);
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->prefix('admin')->name('admin.')->group(function () {
            Route::get('artigos/lixeira', [ArtigoController::class, 'trashed'])->name('artigos.trashed');
            Route::resource('artigos', ArtigoController::class);
            Route::post('media/upload', [ArquivoController::class, 'upload'])->name('media.upload');
            Route::post('media/update', [ArquivoController::class, 'update'])->name('media.update');
            Route::get('media/grid', [ArquivoController::class, 'grid'])->name('media.grid');
            Route::post('media/editor-upload', [ArquivoController::class, 'editorUpload'])->name('media.editor-upload');
            Route::delete('media/{id}', [ArquivoController::class, 'delete'])->name('media.delete');
        });
        Route::get('artigos/{id}/{slug}', fn () => 'site')->name('artigos.show');
    }

    protected function entrar(string ...$permissoes): Pessoa
    {
        $pessoa = Pessoa::create(['name' => 'Maria', 'is_admin' => false, 'permissoes' => $permissoes]);
        $this->actingAs($pessoa);

        return $pessoa;
    }

    protected function entrarComoAdmin(): Pessoa
    {
        $pessoa = Pessoa::create(['name' => 'Ana', 'is_admin' => true]);
        $this->actingAs($pessoa);

        return $pessoa;
    }

    protected function artigo(string $nome = 'Primeiro'): Artigo
    {
        return Artigo::create(['nome' => $nome, 'slug' => strtolower($nome)]);
    }

    private function criarTabelas(): void
    {
        (include dirname((new \ReflectionClass(MediaLibraryServiceProvider::class))->getFileName(), 2) . '/database/migrations/create_media_table.php.stub')->up();
        Schema::create('logs', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('log_name')->nullable();
            $tabela->text('description');
            $tabela->nullableMorphs('subject');
            $tabela->nullableMorphs('causer');
            $tabela->string('event')->nullable();
            $tabela->json('properties')->nullable();
            $tabela->uuid('batch_uuid')->nullable();
            $tabela->timestamps();
        });

        Schema::create('pessoas', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('name');
            $tabela->boolean('is_admin');
            $tabela->json('permissoes')->nullable();
            $tabela->rememberToken();
        });
        Schema::create('artigos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome');
            $tabela->string('slug')->nullable();
            $tabela->boolean('ativo');
            $tabela->softDeletes();
        });
        Schema::create('comentarios', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('titulo');
            $tabela->foreignId('pai_id')->nullable()->constrained('comentarios');
        });
    }
}
