<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Http\Controllers;

use App\Models\Artigo;
use DynamikaSolucoesWeb\AdminBase\Http\Controllers\ControllerBase;
use DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Http\Requests\ArtigoRequest;

class ArtigoController extends ControllerBase
{
    protected string $model = Artigo::class;

    protected string $viewPath = 'artigo';

    protected string $routePrefix = 'admin.artigos';

    protected string $formRequest = ArtigoRequest::class;
}
