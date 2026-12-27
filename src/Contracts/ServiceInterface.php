<?php

namespace DynamikaSolucoesWeb\AdminBase\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface ServiceInterface
{
    public function getAll(string $orderBy = 'created_at', string $orderDirection = 'desc'): Collection;

    public function create(array $attributes): Model;

    public function update(int $id, array $attributes): Model;

    public function delete(int $id): bool;

    /** @throws \Illuminate\Database\Eloquent\ModelNotFoundException */
    public function find(int $id): Model;

    public function getTrashed(): Collection;

    public function opcoesDoFormulario(?Model $model = null): array;

    public function opcoesDosFiltros(): array;
}
