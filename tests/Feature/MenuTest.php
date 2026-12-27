<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use ColorlibHQ\AdminLte\Menu\Filters\HrefFilter;
use DynamikaSolucoesWeb\AdminBase\Support\Menu\BuscaDoTopo;
use DynamikaSolucoesWeb\AdminBase\Support\Menu\ContaDoTopo;
use DynamikaSolucoesWeb\AdminBase\Support\Menu\FiltroMenuAtivoExceto;
use DynamikaSolucoesWeb\AdminBase\Support\Menu\FiltroMenuBloqueado;
use DynamikaSolucoesWeb\AdminBase\Support\Menu\ImagemEmbutida;
use DynamikaSolucoesWeb\AdminBase\Tests\AdminTestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;

class MenuTest extends AdminTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set([
            'adminlte.logo' => 'Prefeitura',
            'adminlte.filters' => [FiltroMenuBloqueado::class, HrefFilter::class, FiltroMenuAtivoExceto::class],
            'adminlte.menu' => [
                ['text' => 'Notícias', 'url' => '/admin/noticias', 'can' => 'noticia.index'],
                ['text' => 'Relatórios', 'url' => '/admin/relatorios', 'can' => 'relatorio.index'],
                ['key' => 'configuracoes', 'text' => 'Configurações', 'topnav_right' => true, 'submenu' => [
                    ['text' => 'Grupos', 'url' => '/admin/grupos', 'can' => 'grupo.index', 'grupo' => 'Acesso'],
                ]],
            ],
        ]);
    }

    public function test_item_sem_permissao_fica_trancado_e_sem_endereco(): void
    {
        $this->operador('noticia.ver');
        $filtro = new FiltroMenuBloqueado;

        $livre = $filtro->transform(['text' => 'Notícias', 'route' => 'admin.noticias.index', 'can' => 'noticia.index']);
        $trancado = $filtro->transform(['text' => 'Relatórios', 'route' => 'admin.relatorios.index', 'class' => 'x', 'can' => ['relatorio.index', 'grupo.index']]);

        $this->assertSame(['text' => 'Notícias', 'route' => 'admin.noticias.index'], $livre);
        $this->assertSame(['#', 'x menu-item-bloqueado', 'bi bi-lock'], [$trancado['url'], $trancado['class'], $trancado['icon']]);
        $this->assertArrayNotHasKey('route', $trancado);
    }

    public function test_grupo_do_menu_so_tranca_quando_todos_os_itens_estao_trancados(): void
    {
        $this->operador('noticia.ver');
        $filtro = new FiltroMenuBloqueado;
        $item = fn (string ...$habilidades) => ['text' => 'Grupo', 'submenu' => array_map(fn ($h) => ['text' => $h, 'can' => $h], $habilidades)];

        $this->assertArrayNotHasKey('class', $filtro->transform($item('noticia.index', 'grupo.index')));
        $trancado = $filtro->transform($item('relatorio.index', 'grupo.index'));
        $this->assertSame('menu-item-bloqueado', $trancado['class']);
        $this->assertSame('menu-item-bloqueado', $filtro->transform($trancado)['class']);
    }

    public function test_sistema_pode_trancar_por_outro_motivo(): void
    {
        $this->operador('noticia.ver');
        $filtro = new class extends FiltroMenuBloqueado
        {
            protected const string ICONE = 'fas fa-lock';

            protected function bloqueioDoSistema(array $item): ?array
            {
                return isset($item['premium']) ? ['classe' => 'menu-item-premium', 'titulo' => 'Recurso Premium', 'data' => ['module-name' => $item['text']]] : null;
            }
        };

        $trancado = $filtro->transform(['text' => 'Obras', 'premium' => 'obras', 'submenu' => [['text' => 'Lista', 'can' => 'noticia.index']]]);

        $this->assertSame(['menu-item-premium', 'fas fa-lock', ['module-name' => 'Obras']], [$trancado['class'], $trancado['icon'], $trancado['data']]);
        $this->assertSame('#', $trancado['submenu'][0]['url']);
    }

    public function test_item_deixa_de_ser_o_atual_nos_enderecos_de_excecao(): void
    {
        $this->operador();
        $this->get('admin/inicio');
        $filtro = new FiltroMenuAtivoExceto;

        $this->assertSame(['text' => 'A', 'active' => false], $filtro->transform(['text' => 'A', 'active' => true, 'active_exceto' => ['admin/inicio']]));
        $this->assertSame(['text' => 'A', 'active' => true], $filtro->transform(['text' => 'A', 'active' => true, 'active_exceto' => ['admin/outra']]));
    }

    public function test_topo_menu_e_conta_aparecem_na_tela(): void
    {
        $this->operador('noticia.ver');
        $tela = $this->tela();

        $this->assertStringContainsString('/admin/noticias"', $tela);
        $this->assertStringNotContainsString('/admin/relatorios"', $tela);
        $this->assertStringContainsString('menu-item-bloqueado', $tela);
        $this->assertStringContainsString('Ir para uma tela', $tela);
        $this->assertStringContainsString('>MS</span>', $tela);
        $this->assertStringContainsString('maria@exemplo.gov.br', $tela);
        $this->assertStringContainsString('painel-configuracoes-grupo">Acesso', $tela);
        $this->assertStringNotContainsString('data-registros=', $tela);
    }

    public function test_sistema_troca_os_textos_da_busca_e_o_endereco_dos_registros(): void
    {
        $this->app->bind(BuscaDoTopo::class, fn () => new class extends BuscaDoTopo
        {
            public function rotulo(): string
            {
                return 'Buscar tela ou instituição';
            }

            public function enderecoDosRegistros(): ?string
            {
                return '/admin/busca';
            }
        });
        $this->administrador();
        $tela = $this->tela();

        $this->assertStringContainsString('Buscar tela ou instituição', $tela);
        $this->assertStringContainsString('data-registros="/admin/busca"', $tela);
    }

    public function test_sistema_com_outro_painel_troca_os_enderecos_da_conta(): void
    {
        $this->app->bind(ContaDoTopo::class, fn () => new class extends ContaDoTopo
        {
            public function enderecoDoInicio(): string
            {
                return '/plataforma';
            }

            public function enderecoDeSaida(): string
            {
                return '/plataforma/sair';
            }
        });
        $this->administrador();
        $tela = $this->tela();

        $this->assertStringContainsString('href="/plataforma" class="brand-link"', $tela);
        $this->assertStringContainsString('action="/plataforma/sair"', $tela);
        $this->assertStringContainsString('>A</span>', $tela);
    }

    public function test_tela_so_aparece_quando_a_pagina_chega_inteira(): void
    {
        $this->administrador();
        $tela = $this->tela();

        $this->assertStringContainsString('<link rel="expect" href="#fim-da-pagina" blocking="render">', $tela);
        $this->assertGreaterThan(strpos($tela, '</main>'), strpos($tela, 'id="fim-da-pagina"'));
    }

    public function test_faixa_do_sistema_aparece_acima_do_conteudo(): void
    {
        $this->administrador();
        $this->assertStringNotContainsString('Acesso de suporte', $this->tela());

        View::addLocation(__DIR__ . '/../Fixtures/faixa');
        View::flushFinderCache();

        $this->assertMatchesRegularExpression('/<main class="app-main">\s+Acesso de suporte/', $this->tela());
    }

    public function test_logo_pequeno_vai_dentro_da_pagina_e_o_resto_vira_endereco(): void
    {
        $arquivo = public_path('logo-de-teste.png');
        file_put_contents($arquivo, 'png');

        $this->assertSame('data:image/png;base64,' . base64_encode('png'), ImagemEmbutida::src('logo-de-teste.png'));
        unlink($arquivo);
        $this->assertSame(asset('logo-de-teste.png'), ImagemEmbutida::src('logo-de-teste.png'));
        $this->assertSame(asset('../.env'), ImagemEmbutida::src('../.env'));
    }

    private function tela(): string
    {
        return Blade::render("@extends('adminlte::master')\n@section('content') conteúdo @endsection");
    }
}
