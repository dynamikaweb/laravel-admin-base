<?php

namespace DynamikaSolucoesWeb\AdminBase\Http\Middleware;

use Closure;
use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigePermissao
{
    public function __construct(private CatalogoPermissoes $catalogo)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user() ?? abort(401);
        $rota = (string) $request->route()?->getActionName();

        abort_unless(str_contains($rota, '@'), 403, 'Acesso negado: rota sem permissão definida.');

        [$controller, $metodo] = explode('@', $rota);
        $recurso = $this->catalogo->recursoDoController(class_basename($controller));

        if ($motivo = $this->bloqueioDoSistema($usuario, $recurso)) {
            abort(403, $motivo);
        }

        if ($usuario->cannot("{$recurso}.{$metodo}")) {
            abort(403, $this->motivoDaRecusa("{$recurso}.{$metodo}"));
        }

        return $next($request);
    }

    protected function bloqueioDoSistema(User $usuario, string $recurso): ?string
    {
        return null;
    }

    private function motivoDaRecusa(string $habilidade): string
    {
        if ($this->catalogo->exclusivoAdmin($habilidade)) {
            return 'Acesso restrito aos administradores do sistema.';
        }

        $permissao = $this->catalogo->rotuloPermissao($this->catalogo->traduzir($habilidade) ?? $habilidade);

        return "Acesso negado. Você precisa da permissão \"{$permissao}\".\nPeça ao administrador para incluí-la no seu grupo de acesso.";
    }
}
