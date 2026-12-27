<?php

namespace DynamikaSolucoesWeb\AdminBase\Livewire;

use DomainException;
use DynamikaSolucoesWeb\AdminBase\Livewire\Concerns\AvisaNaTela;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Columns\ButtonGroupColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\LinkColumn;

abstract class TabelaBase extends DataTableComponent
{
    use AvisaNaTela;

    /** @var array<string, string> */
    public array $sorts = ['id' => 'desc'];

    protected bool $showDuplicate = true;

    protected bool $needsSlug = false;

    protected ?string $recurso = null;

    public function configure(): void
    {
        $this->setPrimaryKey('id')->setPerPageAccepted([25, 50, 100, 150, 200])->setUseHeaderAsFooterDisabled();

        if ($this->needsSlug && ($classe = $this->classeModel())) {
            $this->setAdditionalSelects([(new $classe)->getTable() . '.slug']);
        }

        if (! $this->podeExecutar('destroy')) {
            $this->setBulkActionsDisabled();
        }
    }

    public function configured(): void
    {
        $this->setBulkActionsButtonAttributes(['class' => 'lwt-btn dropdown-toggle', 'default-styling' => false]);
        $this->setSearchDebounce(500);
        $this->setSortingPillsDisabled();
        $this->setHideBulkActionsWhenEmptyEnabled();
        $this->setTdAttributes(fn (Column $coluna) => ['data-rotulo' => $coluna->getTitle()]);
    }

    /** @return array<string, string> */
    public function bulkActions(): array
    {
        return ['confirmDeleteSelected' => 'Deletar Selecionados'];
    }

    public function recursoPermissao(): string
    {
        if ($this->recurso) {
            return $this->recurso;
        }

        $classe = $this->classeModel();

        return Str::kebab($classe ? class_basename($classe) : Str::before(class_basename($this), 'Table'));
    }

    public function podeExportar(): bool
    {
        return true;
    }

    public function confirmDeleteSelected(): void
    {
        if ($this->autorizarAcao('destroy')) {
            $this->pedirConfirmacaoDosSelecionados();
        }
    }

    #[On('execute-bulk-delete')]
    public function deleteSelected()
    {
        if (! $this->autorizarAcao('destroy')) {
            $this->clearSelected();

            return;
        }

        if (! $ids = $this->getSelected()) {
            return;
        }

        $registros = $this->getBuilder()->whereIn($this->getPrimaryKey(), $ids)->get();
        $bloqueados = [];

        foreach ($registros as $registro) {
            try {
                $this->excluirRegistro($registro);
            } catch (DomainException $e) {
                $bloqueados[] = $e->getMessage();
            }
        }

        $this->clearSelected();

        if (! $bloqueados) {
            $this->avisarSucesso('Excluído!', 'Os registros foram removidos com sucesso.');

            return;
        }

        $excluidos = count($registros) - count($bloqueados);

        $this->avisarErroEmHtml('Não permitido!', ($excluidos > 0 ? "{$excluidos} registro(s) removido(s). " : '')
            . 'Os registros abaixo não foram excluídos:<ul style="text-align: left;"><li>' . implode('</li><li>', $bloqueados) . '</li></ul>');
    }

    public function duplicateRecord(int $id): void
    {
        if (! $this->showDuplicate || ! $this->autorizarAcao('store')) {
            return;
        }

        if (! $original = $this->registroDaLista($id)) {
            $this->avisarAtencao('Registro não encontrado.');

            return;
        }

        $this->copiaDe($original)->save();

        $this->avisarSucesso('Duplicado!', 'O registro foi duplicado com sucesso.');
    }

    /** @return class-string<Model>|null */
    protected function classeModel(): ?string
    {
        return $this->model ?? ($this->builder()->getModel()::class);
    }

    protected function podeExecutar(string $metodo): bool
    {
        return (bool) Auth::user()?->can($this->recursoPermissao() . '.' . $metodo);
    }

    protected function autorizarAcao(string $metodo): bool
    {
        if ($this->podeExecutar($metodo)) {
            return true;
        }

        $this->avisarErro('Acesso Negado!', 'Você não tem permissão para realizar esta ação.');

        return false;
    }

    protected function excluirRegistro(Model $registro): void
    {
        $registro->delete();
    }

    protected function registroDaLista(int|string $id): ?Model
    {
        $classe = $this->classeModel();
        $aparece = (clone $this->builder())->where((new $classe)->getQualifiedKeyName(), $id)->exists();

        return $aparece ? $classe::find($id) : null;
    }

    protected function getAcoesColuna(string $routeLinkPrefix, string $permissionName = '', bool $showRedirect = false, ?bool $showDuplicate = null): ButtonGroupColumn
    {
        $recurso = $permissionName ?: Str::singular($routeLinkPrefix);

        $botoes = array_filter(
            $this->configurarBotoes($routeLinkPrefix, $showRedirect, $showDuplicate ?? $this->showDuplicate),
            fn (string $acao) => (bool) Auth::user()?->can($recurso . '.' . ($acao === 'duplicate' ? 'store' : $acao)),
            ARRAY_FILTER_USE_KEY,
        );

        return ButtonGroupColumn::make('Ações')
            ->attributes(fn () => ['class' => 'space-x-2'])
            ->buttons(array_values($botoes));
    }

    /** @return array<string, LinkColumn|null> */
    protected function configurarBotoes(string $routePrefix, bool $showRedirect, bool $showDuplicate): array
    {
        return [
            'show' => $this->botao('View', 'bi bi-eye', 'Visualizar Registro', fn ($row) => route("admin.{$routePrefix}.show", $row)),

            'redirect' => $showRedirect ? $this->botao('Redirect', 'bi bi-globe', 'Visualizar no site', fn ($row) => route("{$routePrefix}.show", ['id' => $row->id, 'slug' => $row->slug]), fn () => [
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
            ]) : null,

            'edit' => $this->botao('Edit', 'bi bi-pencil', 'Editar Registro', fn ($row) => route("admin.{$routePrefix}.edit", $row)),

            'duplicate' => $showDuplicate ? $this->botao('Duplicate', 'bi bi-copy', 'Duplicar Registro', fn () => 'javascript:void(0)', fn ($row) => [
                'wire:click.prevent' => "duplicateRecord({$row->id})",
                'class' => 'text-blue-600',
            ]) : null,

            'destroy' => $this->botao('Delete', 'bi bi-trash3', 'Excluir Registro', fn () => 'javascript:void(0)', fn ($row) => [
                'onclick' => "confirmDelete({$row->id})",
                'class' => 'text-red-600',
            ]),
        ];
    }

    private function botao(string $nome, string $icone, string $dica, callable $endereco, ?callable $atributos = null): LinkColumn
    {
        return LinkColumn::make($nome)
            ->title(fn () => "<i class=\"{$icone} action-icons\"></i>")
            ->location($endereco)
            ->attributes(fn ($row) => ($atributos ? $atributos($row) : []) + ['title' => $dica])
            ->html();
    }

    private function copiaDe(Model $original): Model
    {
        $copia = $original->replicate();
        $campo = isset($copia->nome) ? 'nome' : (isset($copia->titulo) ? 'titulo' : null);

        if ($campo) {
            $copia->{$campo} .= ' (Cópia)';
        }

        if ($this->needsSlug && isset($copia->slug)) {
            $copia->slug = Str::slug(($campo ? $copia->{$campo} : 'copia') . '-' . Str::random(5));
        }

        return $copia;
    }
}
