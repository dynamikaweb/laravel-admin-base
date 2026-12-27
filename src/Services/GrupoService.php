<?php

namespace DynamikaSolucoesWeb\AdminBase\Services;

use DomainException;
use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class GrupoService extends CrudService
{
    public function __construct()
    {
        parent::__construct(new (CatalogoPermissoes::classeDoGrupo()));
    }

    public function opcoesDoFormulario(?Model $model = null): array
    {
        return [
            'selecionadas' => $model ? $model->permissions->pluck('name')->all() : [],
            'totalUsuarios' => $model ? $model->users()->count() : 0,
        ];
    }

    /** @param User&HasRoles $autor */
    public function impedimento(Role $grupo, User $autor, string $acao): ?string
    {
        return match (true) {
            (bool) $autor->is_admin => null,
            $autor->hasRole($grupo) => "Você não pode {$acao} um grupo do qual faz parte. Peça a um administrador.",
            $this->faltamAoAutor($autor, $grupo->permissions->pluck('name')->all()) => "Você não pode {$acao} um grupo que tem permissões que você não possui.",
            default => null,
        };
    }

    /**
     * @param User&HasRoles $autor
     * @param string[] $permissoes
     */
    public function faltamAoAutor(User $autor, array $permissoes): bool
    {
        return ! $autor->is_admin && array_diff($permissoes, $autor->getAllPermissions()->pluck('name')->all()) !== [];
    }

    public function excluir(int $id, User $autor): void
    {
        $grupo = $this->find($id);

        if ($motivo = $this->impedimento($grupo, $autor, 'excluir')) {
            throw new DomainException('<b>' . e($grupo->name) . '</b>: ' . $motivo);
        }

        $grupo->delete();
    }

    public function create(array $attributes): Model
    {
        return $this->gravar(new (CatalogoPermissoes::classeDoGrupo())(['guard_name' => CatalogoPermissoes::GUARD]), $attributes);
    }

    public function update(int|string $id, array $attributes): Model
    {
        return $this->gravar($this->find($id), $attributes);
    }

    private function gravar(Role $grupo, array $dados): Role
    {
        return DB::transaction(function () use ($grupo, $dados) {
            $grupo->forceFill(['name' => $dados['name'], 'descricao' => $dados['descricao'] ?? null])->save();
            $grupo->syncPermissions($dados['permissoes'] ?? []);

            return $grupo;
        });
    }
}
