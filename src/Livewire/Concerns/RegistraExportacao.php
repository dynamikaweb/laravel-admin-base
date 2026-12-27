<?php

namespace DynamikaSolucoesWeb\AdminBase\Livewire\Concerns;

use DynamikaSolucoesWeb\AdminBase\Contracts\AutorDaAcao;
use Illuminate\Support\Facades\Auth;

trait RegistraExportacao
{
    /** @param class-string|null $modelClass */
    public function registrarLogExportacao(string $modelName, string $formato, ?string $modelClass = null)
    {
        $atividade = activity(strtolower($modelName))
            ->causedBy(Auth::user())
            ->withProperties([
                'tipo_acao' => 'exportacao',
                'formato' => $formato,
                'filtros_aplicados' => method_exists($this, 'getAppliedFilters') ? $this->getAppliedFilters() : [],
                'busca' => method_exists($this, 'getSearch') ? $this->getSearch() : null,
                'ip' => request()->ip(),
                'causer_name' => app(AutorDaAcao::class)->nome(),
                'user_agent' => request()->userAgent(),
                'termo_aceito' => true,
            ]);

        if ($modelClass && class_exists($modelClass)) {
            $atividade->performedOn(new $modelClass);
        }

        $atividade->log('Exportou Dados');
    }
}
