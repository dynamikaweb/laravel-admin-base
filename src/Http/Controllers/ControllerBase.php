<?php

namespace DynamikaSolucoesWeb\AdminBase\Http\Controllers;

use DomainException;
use DynamikaSolucoesWeb\AdminBase\Services\CrudService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

abstract class ControllerBase
{
    protected $service;

    /** @var class-string<\Illuminate\Database\Eloquent\Model> */
    protected string $model;

    protected string $viewPath;

    protected string $routePrefix;

    /** @var class-string<\Illuminate\Foundation\Http\FormRequest> */
    protected string $formRequest;

    protected bool $createWithMultipleUploads = false;

    public function __construct($service = null)
    {
        $this->service = $service ?? CrudService::para($this->model);
    }

    public function index()
    {
        return view("{$this->viewPath}.index");
    }

    public function create()
    {
        return view("{$this->viewPath}.create", ['model' => null, ...$this->additionalData()]);
    }

    public function store(Request $request)
    {
        $dados = app($this->formRequest)->validated();
        $model = $this->gravar(fn () => $this->service->create($dados));

        return $this->createWithMultipleUploads
            ? redirect()->route("{$this->routePrefix}.edit", $model->id)->with('success', 'Registro criado com sucesso, Agora você pode incluir os anexos!')
            : redirect()->route("{$this->routePrefix}.index")->with('success', 'Registro criado com sucesso!');
    }

    public function show($id)
    {
        return view("{$this->viewPath}.show", ['model' => $this->service->find($id)]);
    }

    public function edit($id)
    {
        $model = $this->service->find($id);

        return view("{$this->viewPath}.edit", ['model' => $model, ...$this->additionalData($model)]);
    }

    public function update(Request $request, $id)
    {
        $dados = app($this->formRequest)->validated();
        $model = $this->gravar(fn () => $this->service->update($id, $dados));

        return redirect()->route("{$this->routePrefix}.show", $model->id)->with('success', 'Registro atualizado com sucesso.');
    }

    public function destroy($id)
    {
        try {
            $this->service->delete($id);
        } catch (DomainException $e) {
            return redirect()->back()->with('error_html', $e->getMessage());
        }

        return redirect()->route("{$this->routePrefix}.index")->with('success', 'Registro deletado com sucesso.');
    }

    public function trashed()
    {
        abort_unless((bool) Auth::user()?->is_admin, 403);

        return view("{$this->viewPath}.trashed", ['models' => $this->service->getTrashed()]);
    }

    protected function gravar(callable $gravacao)
    {
        return DB::transaction($gravacao);
    }

    protected function additionalData($model = null): array
    {
        return $this->service->opcoesDoFormulario($model);
    }
}
