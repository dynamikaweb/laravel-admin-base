<?php

namespace DynamikaSolucoesWeb\AdminBase\Livewire;

use Carbon\CarbonInterface;
use DynamikaSolucoesWeb\AdminBase\Livewire\Concerns\AvisaNaTela;
use DynamikaSolucoesWeb\AdminBase\Support\Lixeira;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Columns\ButtonGroupColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\LinkColumn;

class LixeiraTable extends DataTableComponent
{
    use AvisaNaTela;

    /** @var class-string<\Illuminate\Database\Eloquent\Model> */
    #[Locked]
    public string $modelPath;

    #[Locked]
    public string $routePrefix;

    /** @var array<string, string> */
    #[Locked]
    public array $extraColumns = [];

    #[Locked]
    public ?int $itemToDelete = null;

    public function configure(): void
    {
        $this->setPrimaryKey('id')->setPerPageAccepted([50, 100, 150, 200])->setSearchDebounce(500);
        $this->setBulkActionsButtonAttributes(['class' => 'lwt-btn dropdown-toggle', 'default-styling' => false]);
        $this->setDefaultSort('deleted_at', 'desc');

        if (Lixeira::dias() > 0) {
            $this->setConfigurableAreas(['before-tools' => ['admin.commons._aviso-lixeira', ['dias' => Lixeira::dias()]]]);
        }

        $this->setBulkActions([
            'restoreSelected' => 'Restaurar Selecionados',
            'confirmDeleteSelected' => 'Excluir Permanentemente',
        ]);
    }

    public function builder(): Builder
    {
        return $this->modelPath::query()->onlyTrashed();
    }

    /** @return list<Column> */
    public function columns(): array
    {
        $extras = array_map(
            fn (string $titulo, string $campo) => Column::make($titulo, $campo)->searchable()->sortable(),
            array_keys($this->extraColumns),
            $this->extraColumns,
        );

        return [
            Column::make('ID', 'id')->sortable(),
            ...$extras,
            Column::make('Deletado em', 'deleted_at')
                ->format(fn ($valor) => $valor ? $valor->format('d/m/Y H:i') : '-')
                ->sortable(),
            Column::make('Exclusão definitiva', 'deleted_at')
                ->format(fn ($valor) => $this->seloDoPrazo(Lixeira::saiEm($valor)))
                ->html(),
            ButtonGroupColumn::make('Ações')
                ->attributes(fn () => ['class' => 'd-flex gap-2'])
                ->buttons([
                    $this->botao('Restaurar', 'bi bi-arrow-counterclockwise', 'btn-success', 'Restaurar Registro', 'restore'),
                    $this->botao('Apagar', 'bi bi-trash3', 'btn-danger', 'Excluir Permanentemente', 'delete'),
                ]),
        ];
    }

    public function restoreSelected(): void
    {
        if (! $this->autorizado() || ! $ids = $this->selecionadosOuAviso()) {
            return;
        }

        $this->builder()->whereIn('id', $ids)->restore();
        $this->clearSelected();
        $this->avisarSucesso('Restaurados!', 'Os registros foram restaurados com sucesso.');
    }

    public function confirmDeleteSelected(): void
    {
        if ($this->autorizado()) {
            $this->pedirConfirmacaoDosSelecionados();
        }
    }

    #[On('execute-bulk-delete')]
    public function forceDeleteSelected(): void
    {
        if (! $this->autorizado()) {
            return;
        }

        $this->builder()->whereIn('id', $this->getSelected())->get()->each->forceDelete();
        $this->clearSelected();
        $this->avisarSucesso('Excluído!', 'Os registros foram removidos permanentemente.');
    }

    public function restore($id): void
    {
        if ($this->autorizado() && $registro = $this->builder()->find($id)) {
            $registro->restore();
            $this->avisarSucesso('Restaurado!', 'O registro foi restaurado com sucesso.');
        }
    }

    public function delete($id): void
    {
        if ($this->autorizado()) {
            $this->itemToDelete = $id;
            $this->dispatch('swal:confirm-single-delete', ['id' => $id]);
        }
    }

    #[On('execute-single-delete')]
    public function executeDelete(): void
    {
        if (! $this->autorizado() || ! $this->itemToDelete) {
            return;
        }

        if ($registro = $this->builder()->find($this->itemToDelete)) {
            $registro->forceDelete();
            $this->itemToDelete = null;
            $this->avisarSucesso('Excluído!', 'O registro foi removido permanentemente.');
        }
    }

    protected function autorizado(): bool
    {
        if (Auth::user()?->is_admin) {
            return true;
        }

        $this->avisarErro('Acesso Negado!', 'Somente administradores podem restaurar ou excluir itens da lixeira.');

        return false;
    }

    private function seloDoPrazo(?CarbonInterface $data): string
    {
        if (! $data) {
            return '<span class="text-muted">Manual</span>';
        }

        $dias = (int) ceil(now()->diffInDays($data, false));
        $cor = $dias <= 3 ? 'danger' : ($dias <= 7 ? 'warning' : 'light border');
        $texto = $dias <= 0 ? 'Na próxima limpeza' : ($dias === 1 ? 'Em 1 dia' : "Em {$dias} dias");

        return "<span class=\"badge text-bg-{$cor}\" title=\"{$data->format('d/m/Y')}\">{$texto}</span>";
    }

    private function botao(string $nome, string $icone, string $cor, string $dica, string $acao): LinkColumn
    {
        return LinkColumn::make($nome)
            ->title(fn () => "<i class=\"{$icone} action-icons\"></i>")
            ->location(fn () => '#')
            ->html()
            ->attributes(fn ($row) => [
                'class' => "btn btn-sm {$cor}",
                'title' => $dica,
                'wire:click.prevent' => "{$acao}({$row->id})",
            ]);
    }
}
