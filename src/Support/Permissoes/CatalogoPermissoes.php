<?php

namespace DynamikaSolucoesWeb\AdminBase\Support\Permissoes;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;

class CatalogoPermissoes
{
    public const string GUARD = 'admin';

    public const array ACOES = ['ver', 'criar', 'editar', 'excluir'];

    public const string SETOR_OUTROS = 'outros';

    private const string NAMESPACE_ADMIN = 'App\\Http\\Controllers\\Admin\\';

    /** @return class-string<Role> */
    public static function classeDoGrupo(): string
    {
        return config('permission.models.role');
    }

    private function rotas(): array
    {
        return once(fn () => Cache::rememberForever(
            'permissoes:rotas:' . $this->versaoDasRotas(),
            fn () => $this->varrerRotas(),
        ));
    }

    protected function versaoDasRotas(): string
    {
        $arquivos = [base_path('routes/admin.php'), config_path('permissoes.php'), app_path('Http/Controllers/Admin')];
        $rotasEmCache = app()->getCachedRoutesPath();

        if (is_file($rotasEmCache)) {
            $arquivos[] = $rotasEmCache;
        }

        return md5(implode('|', array_map(fn ($f) => $f . ':' . (@filemtime($f) ?: 0), $arquivos)) . '|' . count(Route::getRoutes()));
    }

    /** @return array{acoes: array<string, string[]>, metodos: array<string, string>, aliases: array<string, string>} */
    private function varrerRotas(): array
    {
        $acoes = [];
        $metodos = [];
        $aliases = [];

        foreach (Route::getRoutes() as $rota) {
            if (! $destino = $this->controllerDoAdmin((string) $rota->getActionName())) {
                continue;
            }

            [$recurso, $metodo] = $destino;
            $acao = $this->acaoDoMetodo($recurso, $metodo, $rota->methods());
            $metodos["{$recurso}.{$metodo}"] = $acao;
            $acoes[$recurso][$acao] = true;

            if (preg_match('/^admin\.([a-z0-9-]+)\./', (string) $rota->getName(), $m) && $m[1] !== $recurso) {
                $aliases[$m[1]] ??= $recurso;
                $aliases[Str::singular($m[1])] ??= $recurso;
            }
        }

        $acoes = array_map(fn ($a) => array_values(array_intersect(self::ACOES, array_keys($a))), $acoes);

        return compact('acoes', 'metodos', 'aliases');
    }

    /** @return array{0: string, 1: string}|null */
    private function controllerDoAdmin(string $acao): ?array
    {
        if (! str_starts_with($acao, self::NAMESPACE_ADMIN) || ! str_contains($acao, '@')) {
            return null;
        }

        [$controller, $metodo] = explode('@', $acao);
        $classe = Str::after($controller, self::NAMESPACE_ADMIN);

        return str_contains($classe, '\\') || ! method_exists($controller, $metodo) ? null : [$this->recursoDoController($classe), $metodo];
    }

    public function recursoDoController(string $classeCurta): string
    {
        return Str::kebab(Str::beforeLast($classeCurta, 'Controller'));
    }

    public function acaoDoMetodo(string $recurso, string $metodo, array $verbos = []): string
    {
        if (in_array($metodo, self::ACOES, true)) {
            return $metodo;
        }

        $excecao = config('permissoes.excecoes', [])["{$recurso}.{$metodo}"] ?? null;
        if ($excecao) {
            return $excecao;
        }

        $m = strtolower($metodo);

        return match (true) {
            in_array($m, ['create', 'store', 'duplicate', 'duplicar'], true) => 'criar',
            in_array($m, ['edit', 'update'], true) => 'editar',
            in_array($m, ['destroy', 'forcedelete', 'restore', 'delete'], true),
                str_starts_with($m, 'delete'), str_starts_with($m, 'excluir') => 'excluir',
            in_array($m, ['index', 'show', 'trashed'], true),
                str_starts_with($m, 'index'), str_starts_with($m, 'show'), str_starts_with($m, 'export'),
                str_starts_with($m, 'download'), str_starts_with($m, 'estatistica'), str_starts_with($m, 'relatorio') => 'ver',
            $verbos !== [] && array_diff($verbos, ['GET', 'HEAD']) === [] => 'ver',
            in_array('DELETE', $verbos, true) => 'excluir',
            default => 'editar',
        };
    }

    public function modulos(): array
    {
        return array_diff_key($this->rotas()['acoes'], array_flip($this->basicos()), array_flip($this->somenteAdmin()));
    }

    public function somenteAdmin(): array
    {
        return config('permissoes.recursos_somente_admin', []);
    }

    public function exclusivoAdmin(string $habilidade): bool
    {
        return in_array($habilidade, config('permissoes.somente_admin', []), true)
            || in_array(Str::before($habilidade, '.'), $this->somenteAdmin(), true);
    }

    public function basicos(): array
    {
        return config('permissoes.basicos', []);
    }

    /** @return array<string, string> */
    public function acoes(): array
    {
        return config('permissoes.acoes', array_combine(self::ACOES, array_map($this->rotuloAcao(...), self::ACOES)));
    }

    public function rotuloAcao(string $acao): string
    {
        return config("permissoes.acoes.{$acao}", Str::headline($acao));
    }

    public function rotuloModulo(string $recurso): string
    {
        foreach (config('permissoes.setores', []) as $setor) {
            if (isset($setor['modulos'][$recurso])) {
                return $setor['modulos'][$recurso];
            }
        }

        return Str::headline($recurso);
    }

    public function rotuloPermissao(string $permissao): string
    {
        [$recurso, $acao] = array_pad(explode('.', $permissao, 2), 2, '');

        return $this->rotuloModulo($recurso) . ' › ' . $this->rotuloAcao($acao);
    }

    /** @return array<string, array{nome: string, icone: string, descricao: string, modulos: array<string, array{nome: string, acoes: string[]}>}> */
    public function setores(): array
    {
        $modulos = $this->modulos();
        $setores = [];
        $usados = [];

        foreach (config('permissoes.setores', []) as $chave => $setor) {
            $lista = [];
            foreach ($setor['modulos'] as $recurso => $nome) {
                if (isset($modulos[$recurso])) {
                    $lista[$recurso] = ['nome' => $nome, 'acoes' => $modulos[$recurso]];
                    $usados[$recurso] = true;
                }
            }
            if ($lista) {
                $setores[$chave] = ['nome' => $setor['nome'], 'icone' => $setor['icone'] ?? 'fas fa-folder', 'descricao' => $setor['descricao'] ?? '', 'modulos' => $lista];
            }
        }

        $outros = array_diff_key($modulos, $usados);
        if ($outros) {
            ksort($outros);
            $lista = [];
            foreach ($outros as $recurso => $acoes) {
                $lista[$recurso] = ['nome' => Str::headline($recurso), 'acoes' => $acoes];
            }
            $setores[self::SETOR_OUTROS] = [
                'nome' => 'Outros',
                'icone' => 'fas fa-puzzle-piece',
                'descricao' => 'Módulos ainda não classificados em um setor (config/permissoes.php).',
                'modulos' => $lista,
            ];
        }

        return $setores;
    }

    public function permissoesEsperadas(): array
    {
        $nomes = [];
        foreach ($this->modulos() as $recurso => $acoes) {
            foreach ($acoes as $acao) {
                $nomes[] = "{$recurso}.{$acao}";
            }
        }

        return $nomes;
    }

    public function permissoesDoSetor(string $setor): array
    {
        $nomes = [];
        foreach ($this->setores()[$setor]['modulos'] ?? [] as $recurso => $modulo) {
            foreach ($modulo['acoes'] as $acao) {
                $nomes[] = "{$recurso}.{$acao}";
            }
        }

        $modulos = $this->modulos();
        foreach (config("permissoes.setores.{$setor}.modulos_extras", []) as $recurso) {
            foreach ($modulos[$recurso] ?? [] as $acao) {
                $nomes[] = "{$recurso}.{$acao}";
            }
        }

        return array_values(array_unique($nomes));
    }

    public function traduzir(string $habilidade): ?string
    {
        if (! preg_match('/^([a-z0-9-]+)\.([A-Za-z0-9_]+)$/', $habilidade, $m)) {
            return null;
        }

        [, $recurso, $metodo] = $m;
        $rotas = $this->rotas();

        if (! isset($rotas['acoes'][$recurso]) && isset($rotas['aliases'][$recurso])) {
            $recurso = $rotas['aliases'][$recurso];
        }

        if (! isset($rotas['acoes'][$recurso])) {
            return null;
        }

        $acao = $rotas['metodos']["{$recurso}.{$metodo}"] ?? $this->acaoDoMetodo($recurso, $metodo);

        return "{$recurso}.{$acao}";
    }

    /** @param User&HasRoles $usuario */
    public function autorizar(User $usuario, string $habilidade): ?bool
    {
        if ($this->exclusivoAdmin($habilidade)) {
            return (bool) $usuario->is_admin;
        }

        $permissao = $this->traduzir($habilidade);
        $recursos = [Str::before($habilidade, '.'), Str::before((string) $permissao, '.')];

        if (array_intersect($recursos, $this->basicos())) {
            return true;
        }

        return $permissao === null ? null : $usuario->checkPermissionTo($permissao, self::GUARD);
    }

    /** @return array{criadas: string[], removidas: string[], total: int} */
    public function sincronizar(?callable $log = null, bool $removerObsoletas = true): array
    {
        $log ??= fn (...$args) => null;
        $esperadas = $this->permissoesEsperadas();
        $existentes = Permission::where('guard_name', self::GUARD)->pluck('name')->all();
        $criadas = array_values(array_diff($esperadas, $existentes));
        $removidas = $removerObsoletas ? array_values(array_diff($existentes, $esperadas)) : [];

        $this->ondeFicamAsPermissoes(fn () => $this->gravarPermissoes($criadas, $removidas, $log));

        if ($criadas) {
            $this->ondeFicamOsGrupos(fn () => $this->darAosGruposDoSetor($criadas, $log));
        }

        return ['criadas' => $criadas, 'removidas' => $removidas, 'total' => count($esperadas)];
    }

    protected function ondeFicamAsPermissoes(callable $gravacao): void
    {
        $gravacao();
    }

    protected function ondeFicamOsGrupos(callable $gravacao): void
    {
        $gravacao();
    }

    /**
     * @param string[] $criadas
     * @param string[] $removidas
     */
    private function gravarPermissoes(array $criadas, array $removidas, callable $log): void
    {
        $this->esquecerPermissoesEmCache();

        foreach ($criadas as $nome) {
            Permission::create(['name' => $nome, 'guard_name' => self::GUARD]);
            $log("Nova permissão: {$this->rotuloPermissao($nome)} ({$nome})");
        }

        if ($removidas) {
            Permission::where('guard_name', self::GUARD)->whereIn('name', $removidas)->delete();
            $log('Removidas ' . count($removidas) . ' permissões que não existem mais.');
        }

        $this->esquecerPermissoesEmCache();
    }

    /** @param string[] $criadas */
    private function darAosGruposDoSetor(array $criadas, callable $log): void
    {
        $this->esquecerPermissoesEmCache();

        foreach ($criadas as $nome) {
            foreach ($this->gruposPadraoDaPermissao($nome) as $grupo) {
                $grupo->givePermissionTo($nome);
                $log("  {$nome} adicionada ao grupo \"{$grupo->name}\"");
            }
        }

        $this->esquecerPermissoesEmCache();
    }

    private function esquecerPermissoesEmCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return Collection<int, Role> */
    private function gruposPadraoDaPermissao(string $permissao): Collection
    {
        $recurso = Str::before($permissao, '.');

        $nomes = collect(config('permissoes.setores', []))
            ->filter(fn ($setor) => isset($setor['modulos'][$recurso]) || in_array($recurso, $setor['modulos_extras'] ?? [], true))
            ->pluck('nome');

        return $nomes->isEmpty() ? collect() : self::classeDoGrupo()::whereIn('name', $nomes)->where('guard_name', self::GUARD)->get();
    }

    public function resumir(iterable $permissoes): Collection
    {
        $nomes = collect($permissoes)->map(fn ($p) => is_string($p) ? $p : $p->name)->flip();

        return collect($this->setores())->map(function ($setor, $chave) use ($nomes) {
            $total = 0;
            $marcadas = 0;
            foreach ($setor['modulos'] as $recurso => $modulo) {
                foreach ($modulo['acoes'] as $acao) {
                    $total++;
                    $marcadas += isset($nomes["{$recurso}.{$acao}"]) ? 1 : 0;
                }
            }

            return ['nome' => $setor['nome'], 'icone' => $setor['icone'], 'marcadas' => $marcadas, 'total' => $total];
        })->filter(fn ($s) => $s['marcadas'] > 0);
    }

    public function criarGruposPadrao(bool $redefinir = false): array
    {
        $resultado = [];

        foreach ($this->setores() as $chave => $setor) {
            if ($chave === self::SETOR_OUTROS) {
                continue;
            }

            $grupo = self::classeDoGrupo()::firstOrCreate(['name' => $setor['nome'], 'guard_name' => self::GUARD]);
            $permissoes = $this->permissoesDoSetor($chave);

            if ($grupo->wasRecentlyCreated || $redefinir) {
                $grupo->forceFill(['descricao' => $setor['descricao'] ?: null])->save();
                $grupo->syncPermissions($permissoes);
            }

            $resultado[$setor['nome']] = ['criado' => $grupo->wasRecentlyCreated, 'permissoes' => count($permissoes)];
        }

        $this->esquecerPermissoesEmCache();

        return $resultado;
    }
}
