<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Livewire;

use App\Models\Artigo;
use DynamikaSolucoesWeb\AdminBase\Livewire\Concerns\ComExclusao;
use DynamikaSolucoesWeb\AdminBase\Livewire\Concerns\RegistraExportacao;
use DynamikaSolucoesWeb\AdminBase\Livewire\TabelaBase;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

class ArtigoTable extends TabelaBase
{
    use ComExclusao, RegistraExportacao;

    protected $model = Artigo::class;

    protected bool $needsSlug = true;

    public function builder(): Builder
    {
        return Artigo::query()->where('nome', '!=', 'Oculto');
    }

    public function columns(): array
    {
        return [Column::make('Id', 'id'), Column::make('Nome', 'nome')->searchable(), $this->getAcoesColuna('artigos', showRedirect: true)];
    }
}
