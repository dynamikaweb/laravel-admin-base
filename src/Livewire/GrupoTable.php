<?php

namespace DynamikaSolucoesWeb\AdminBase\Livewire;

use DynamikaSolucoesWeb\AdminBase\Livewire\Concerns\ComExclusao;
use DynamikaSolucoesWeb\AdminBase\Services\GrupoService;
use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Columns\ButtonGroupColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\LinkColumn;

class GrupoTable extends TabelaBase
{
    use ComExclusao;

    protected ?string $recurso = 'grupo';

    public function boot(): void
    {
        $this->model = CatalogoPermissoes::classeDoGrupo();
    }

    public function configure(): void
    {
        parent::configure();
        $this->setAdditionalSelects(['descricao']);
    }

    public function builder(): Builder
    {
        return CatalogoPermissoes::classeDoGrupo()::query()->with('permissions:id,name')->withCount('users');
    }

    public function columns(): array
    {
        $catalogo = app(CatalogoPermissoes::class);

        return [
            Column::make('Nome', 'name')->sortable()->searchable()
                ->format(fn ($value, $row) => $this->nomeComDescricao($value, $row->descricao))
                ->html(),
            Column::make('Setores', 'id')
                ->label(fn ($row) => $catalogo->resumir($row->permissions)->map($this->etiquetaDoSetor(...))->implode(' ') ?: '<span class="text-muted">Nenhuma permissão</span>')
                ->html(),
            Column::make('Usuários', 'id')
                ->label(fn ($row) => '<span class="badge text-bg-secondary">' . (int) $row->users_count . '</span>')
                ->html(),
            ButtonGroupColumn::make('Ações')
                ->attributes(fn () => ['class' => 'space-x-2'])
                ->buttons([
                    LinkColumn::make('Edit')
                        ->title(fn () => '<i class="bi bi-pencil action-icons"></i><span class="visually-hidden">Editar</span>')
                        ->location(fn ($row) => route('admin.grupos.edit', $row))
                        ->attributes(fn () => ['title' => 'Editar'])
                        ->html(),
                    LinkColumn::make('Delete')
                        ->title(fn () => '<i class="bi bi-trash3 action-icons"></i><span class="visually-hidden">Excluir</span>')
                        ->location(fn () => 'javascript:void(0)')
                        ->attributes(fn ($row) => [
                            'onclick' => "confirmDelete({$row->id})",
                            'class' => 'text-red-600',
                            'title' => $row->users_count ? "Excluir (os {$row->users_count} usuários perdem estas permissões)" : 'Excluir',
                        ])
                        ->html(),
                ]),
        ];
    }

    protected function excluirRegistro(Model $registro): void
    {
        app(GrupoService::class)->excluir($registro->id, Auth::user());
    }

    private function nomeComDescricao(string $nome, ?string $descricao): string
    {
        return '<strong>' . e($nome) . '</strong>' . ($descricao ? '<br><small class="text-muted">' . e($descricao) . '</small>' : '');
    }

    /** @param array{nome: string, icone: string, marcadas: int, total: int} $setor */
    private function etiquetaDoSetor(array $setor): string
    {
        $completo = $setor['marcadas'] === $setor['total'];

        return sprintf(
            '<span class="badge %s me-1" title="%d de %d permissões do setor"><i class="%s me-1"></i>%s%s</span>',
            $completo ? 'text-bg-primary' : 'text-bg-light border',
            $setor['marcadas'],
            $setor['total'],
            e($setor['icone']),
            e($setor['nome']),
            $completo ? '' : " ({$setor['marcadas']}/{$setor['total']})",
        );
    }
}
