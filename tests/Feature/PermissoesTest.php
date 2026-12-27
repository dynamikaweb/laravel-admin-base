<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use App\Http\Controllers\Admin\NoticiaController;
use App\Models\Equipe;
use DynamikaSolucoesWeb\AdminBase\Database\Seeders\GruposPermissoesSeeder;
use DynamikaSolucoesWeb\AdminBase\Http\Middleware\ExigePermissao;
use DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes;
use DynamikaSolucoesWeb\AdminBase\Tests\AdminTestCase;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissoesTest extends AdminTestCase
{
    public function test_permissoes_saem_das_rotas_sem_os_basicos_nem_os_so_de_administrador(): void
    {
        $this->assertEqualsCanonicalizing([
            'noticia.ver', 'noticia.criar', 'noticia.editar', 'noticia.excluir',
            'grupo.ver', 'grupo.criar', 'grupo.editar', 'grupo.excluir',
            'relatorio.ver', 'contato.ver',
        ], $this->catalogo->permissoesEsperadas());
    }

    #[DataProvider('habilidades')]
    public function test_habilidade_vira_a_permissao_do_modulo(string $habilidade, ?string $permissao): void
    {
        $this->assertSame($permissao, $this->catalogo->traduzir($habilidade));
    }

    public static function habilidades(): array
    {
        return [
            'metodo do controller' => ['noticia.store', 'noticia.criar'],
            'excecao do sistema' => ['noticia.publicar', 'noticia.editar'],
            'nome da rota diferente do controller' => ['mensagens.index', 'contato.ver'],
            'acao direta' => ['noticia.excluir', 'noticia.excluir'],
            'modulo que nao existe' => ['nada.ver', null],
            'fora do formato' => ['noticia', null],
        ];
    }

    public function test_sincronizar_cria_remove_e_repetir_nao_muda_nada(): void
    {
        Permission::create(['name' => 'antigo.ver', 'guard_name' => 'admin']);

        $primeira = $this->catalogo->sincronizar();
        $segunda = $this->catalogo->sincronizar();

        $this->assertCount(10, $primeira['criadas']);
        $this->assertSame(['antigo.ver'], $primeira['removidas']);
        $this->assertSame(['criadas' => [], 'removidas' => [], 'total' => 10], $segunda);
    }

    public function test_sincronizar_recria_as_permissoes_de_um_banco_restaurado_com_cache_antigo(): void
    {
        $this->catalogo->sincronizar();
        app(PermissionRegistrar::class)->getPermissions();
        DB::table('permissions')->delete();

        $this->assertCount(10, $this->catalogo->sincronizar()['criadas']);
    }

    public function test_permissao_nova_entra_no_grupo_do_setor_sem_mexer_nos_ajustes(): void
    {
        $this->seed(GruposPermissoesSeeder::class);
        $comunicacao = Role::findByName('Comunicação', 'admin');
        $comunicacao->revokePermissionTo('noticia.excluir');
        Permission::findByName('noticia.criar', 'admin')->delete();

        $this->catalogo->sincronizar();

        $this->assertEqualsCanonicalizing(['noticia.ver', 'noticia.criar', 'noticia.editar'], $comunicacao->fresh()->permissions->pluck('name')->all());
        $this->assertFalse(Role::findByName('Acessos', 'admin')->permissions->contains('name', 'noticia.criar'));
    }

    public function test_comando_cria_um_grupo_por_setor_e_mantem_o_que_ja_existe(): void
    {
        $this->artisan('permissoes:sincronizar')->expectsOutputToContain('Nenhum grupo de acesso cadastrado')->assertSuccessful();
        $this->artisan('permissoes:sincronizar --grupos')->expectsOutputToContain('Grupo "Comunicação": criado')->assertSuccessful();
        Role::findByName('Comunicação', 'admin')->syncPermissions('noticia.ver');
        $this->artisan('permissoes:sincronizar --grupos')->expectsOutputToContain('Grupo "Comunicação": já existia, mantido')->assertSuccessful();

        $this->assertSame(1, Role::findByName('Comunicação', 'admin')->permissions()->count());
        $this->assertSame(5, Role::findByName('Acessos', 'admin')->permissions()->count());
        $this->assertSame(2, Role::count());
    }

    public function test_modulo_fora_dos_setores_aparece_em_outros(): void
    {
        $setores = $this->catalogo->setores();

        $this->assertSame(['contato', 'relatorio'], array_keys($setores['outros']['modulos']));
        $this->assertSame(['noticia'], array_keys($setores['comunicacao']['modulos']));
    }

    public function test_sistema_pode_gravar_permissoes_e_grupos_em_mais_de_um_banco(): void
    {
        $catalogo = new class extends CatalogoPermissoes
        {
            public array $passagens = [];

            protected function ondeFicamAsPermissoes(callable $gravacao): void
            {
                $this->passagens[] = 'permissoes';
                parent::ondeFicamAsPermissoes($gravacao);
            }

            protected function ondeFicamOsGrupos(callable $gravacao): void
            {
                $this->passagens[] = 'grupos';
                parent::ondeFicamOsGrupos($gravacao);
            }
        };

        $catalogo->sincronizar();
        $catalogo->sincronizar();

        $this->assertSame(['permissoes', 'grupos', 'permissoes'], $catalogo->passagens);
        $this->assertSame(10, Permission::count());
    }

    public function test_grupo_usa_o_model_configurado_no_sistema(): void
    {
        config(['permission.models.role' => Equipe::class]);

        $this->assertInstanceOf(Equipe::class, $this->grupo('Redação', 'noticia.ver'));
    }

    public function test_rota_so_abre_com_a_permissao_do_modulo(): void
    {
        $this->operador('noticia.ver', 'relatorio.ver');

        $this->get('admin/noticias')->assertOk();
        $this->get('admin/relatorios')->assertOk();
        $this->get('admin/noticias/create')->assertForbidden()->assertSee('Notícias › Criar');
        $this->get('admin/noticias/1/publicar')->assertForbidden();
        $this->get('admin/mensagens')->assertForbidden();
    }

    public function test_basico_abre_para_todos_e_o_exclusivo_so_para_administrador(): void
    {
        $operador = $this->operador();

        $this->get('admin/inicio')->assertOk();
        $this->assertTrue($operador->can('suporte.abrir'));
        $this->get('admin/backups')->assertForbidden()->assertSee('Acesso restrito aos administradores');
        $this->assertFalse($operador->can('relatorio.exportar'));

        $this->administrador();
        $this->get('admin/backups')->assertOk();
    }

    public function test_rota_sem_controller_e_recusada_ate_para_administrador(): void
    {
        $this->administrador();

        $this->get('admin/sem-controller')->assertForbidden()->assertSee('rota sem permissão definida');
    }

    public function test_sem_entrar_a_rota_e_recusada(): void
    {
        $this->get('admin/noticias')->assertUnauthorized();
    }

    public function test_conta_desativada_e_desconectada(): void
    {
        $this->operador('noticia.ver')->update(['ativo' => false]);

        $this->get('admin/noticias')->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest('admin');
    }

    public function test_sistema_pode_bloquear_um_modulo_por_conta_propria(): void
    {
        $bloqueio = new class($this->catalogo) extends ExigePermissao
        {
            protected function bloqueioDoSistema(User $usuario, string $recurso): ?string
            {
                return ! $usuario->is_admin && $recurso === 'noticia' ? 'Módulo não contratado.' : null;
            }
        };
        $this->app->instance('bloqueio', $bloqueio);
        Route::get('admin/contratado', [NoticiaController::class, 'index'])->middleware(['web', 'bloqueio']);

        $this->operador('noticia.ver');
        $this->get('admin/contratado')->assertForbidden()->assertSee('Módulo não contratado.');

        $this->administrador();
        $this->get('admin/contratado')->assertOk();
    }
}
