<?php

namespace DynamikaSolucoesWeb\AdminBase\Services;

use DynamikaSolucoesWeb\AdminBase\Contracts\ServiceInterface;
use DynamikaSolucoesWeb\AdminBase\Services\Concerns\SalvaMidia;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrudService implements ServiceInterface
{
    use SalvaMidia;

    public function __construct(protected Model $model)
    {
    }

    /** @param class-string<Model> $modelo */
    public static function para(string $modelo): static
    {
        return new static(app($modelo));
    }

    public function getAll(string $orderBy = 'created_at', string $orderDirection = 'desc'): Collection
    {
        return $this->model->newQuery()->orderBy($orderBy, $orderDirection)->get();
    }

    public function create(array $attributes): Model
    {
        return $this->model->newQuery()->create($attributes);
    }

    public function update(int $id, array $attributes): Model
    {
        $registro = $this->find($id);
        $registro->update($attributes);

        return $registro;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->find($id)->delete();
    }

    public function find(int $id): Model
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function findWhereAtivo(int $id): Model
    {
        return $this->model->newQuery()->where('id', $id)->visivelNoSite()->firstOrFail();
    }

    public function primeiro(): Model
    {
        return $this->model->newQuery()->oldest('id')->first() ?? $this->model->newQuery()->create();
    }

    public function getTrashed(): Collection
    {
        abort_unless($this->usaSoftDeletes(), 404);

        return $this->model->newQuery()->onlyTrashed()->get();
    }

    public function opcoesDoFormulario(?Model $model = null): array
    {
        return [];
    }

    public function opcoesDosFiltros(): array
    {
        return [];
    }

    protected function usaSoftDeletes(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($this->model), true);
    }
}
