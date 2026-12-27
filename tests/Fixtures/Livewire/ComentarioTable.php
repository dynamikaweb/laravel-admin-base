<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Livewire;

use App\Models\Comentario;
use DynamikaSolucoesWeb\AdminBase\Livewire\Concerns\ComExclusao;
use DynamikaSolucoesWeb\AdminBase\Livewire\TabelaBase;
use Rappasoft\LaravelLivewireTables\Views\Column;

class ComentarioTable extends TabelaBase
{
    use ComExclusao;

    protected $model = Comentario::class;

    public function columns(): array
    {
        return [Column::make('Id', 'id'), Column::make('Título', 'titulo')];
    }
}
