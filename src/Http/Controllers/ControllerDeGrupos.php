<?php

namespace DynamikaSolucoesWeb\AdminBase\Http\Controllers;

use DomainException;
use DynamikaSolucoesWeb\AdminBase\Http\Requests\GrupoRequest;
use DynamikaSolucoesWeb\AdminBase\Services\GrupoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

abstract class ControllerDeGrupos extends ControllerBase
{
    protected string $viewPath = 'admin.grupo';

    protected string $routePrefix = 'admin.grupos';

    protected string $formRequest = GrupoRequest::class;

    public function __construct(GrupoService $service)
    {
        parent::__construct($service);
    }

    public function update(Request $request, $id)
    {
        $grupo = $this->service->update($id, app($this->formRequest)->validated());

        return redirect()->route("{$this->routePrefix}.edit", $grupo->id)->with('success', 'Registro atualizado com sucesso.');
    }

    public function destroy($id)
    {
        try {
            $this->service->excluir((int) $id, Auth::user());
        } catch (DomainException $e) {
            return redirect()->back()->with('error_html', $e->getMessage());
        }

        return redirect()->route("{$this->routePrefix}.index")->with('success', 'Registro deletado com sucesso.');
    }
}
