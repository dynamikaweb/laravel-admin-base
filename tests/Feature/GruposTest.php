<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use DynamikaSolucoesWeb\AdminBase\Livewire\GrupoTable;
use DynamikaSolucoesWeb\AdminBase\Tests\AdminTestCase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

class GruposTest extends AdminTestCase
{
    private const array DE_GRUPOS = ['grupo.ver', 'grupo.criar', 'grupo.editar', 'grupo.excluir'];

    public function test_telas_abrem_com_os_modulos_do_proprio_sistema(): void
    {
        $this->administrador();
        $grupo = $this->grupo('Redação', 'noticia.ver');

        $this->get(route('admin.grupos.index'))->assertOk()->assertSee('Redação')->assertSee('dá acesso completo a notícias.');
        $this->get(route('admin.grupos.create'))->assertOk()->assertSee('value="noticia.ver"', false)->assertSee('Grupos de acesso');
        $this->get(route('admin.grupos.edit', $grupo))->assertOk()->assertSee('0 usuários estão neste grupo', false)
            ->assertSeeInOrder(['value="noticia.ver"', 'checked', 'value="noticia.criar"'], false);
    }

    public function test_acoes_da_lista_tem_nome_sem_texto_que_alargue_a_pagina(): void
    {
        $this->administrador();
        $this->grupo('Redação', 'noticia.ver');

        Livewire::test(GrupoTable::class)->assertSee(['title="Editar"', 'title="Excluir"'], false)->assertDontSee('visually-hidden">Editar', false);
    }

    public function test_grava_e_altera_o_grupo(): void
    {
        $this->administrador();
        $this->catalogo->sincronizar();

        $this->post(route('admin.grupos.store'), ['name' => 'Redação', 'descricao' => 'Escreve', 'permissoes' => ['noticia.ver']])->assertRedirect(route('admin.grupos.index'));
        $grupo = Role::findByName('Redação', 'admin');
        $this->assertSame('Escreve', $grupo->descricao);

        $this->put(route('admin.grupos.update', $grupo), ['name' => 'Jornal', 'permissoes' => ['noticia.criar']])->assertRedirect(route('admin.grupos.edit', $grupo));
        $grupo = $grupo->fresh();
        $this->assertSame(['Jornal', null, ['noticia.criar']], [$grupo->name, $grupo->descricao, $grupo->permissions->pluck('name')->all()]);
    }

    public function test_recusa_nome_repetido_grupo_vazio_e_permissao_que_nao_existe(): void
    {
        $this->administrador();
        $this->grupo('Redação', 'noticia.ver');

        $this->post(route('admin.grupos.store'), ['name' => 'Redação'])->assertSessionHasErrors(['name', 'permissoes']);
        $this->post(route('admin.grupos.store'), ['name' => 'Outro', 'permissoes' => ['nada.ver']])->assertSessionHasErrors('permissoes.0');
        $this->post(route('admin.grupos.store'), ['name' => 'Outro', 'permissoes' => [['noticia.ver']]])->assertSessionHasErrors('permissoes.0');
    }

    public function test_quem_nao_e_administrador_nao_concede_o_que_nao_tem(): void
    {
        $this->operador(...self::DE_GRUPOS);

        $this->post(route('admin.grupos.store'), ['name' => 'Redação', 'permissoes' => ['noticia.ver']])->assertSessionHasErrors('permissoes');
        $this->assertSame(0, Role::count());
    }

    public function test_quem_nao_e_administrador_nao_altera_nem_exclui_grupo_acima_dele(): void
    {
        $this->operador(...self::DE_GRUPOS);
        $grupo = $this->grupo('Redação', 'noticia.ver');

        $this->put(route('admin.grupos.update', $grupo), ['name' => 'Redação', 'permissoes' => ['grupo.ver']])->assertSessionHasErrors('permissoes');
        $this->delete(route('admin.grupos.destroy', $grupo))->assertSessionHas('error_html');
        Livewire::test(GrupoTable::class)->call('delete', $grupo->id)->assertDispatched('swal:error');
        $this->assertTrue($grupo->fresh()->hasPermissionTo('noticia.ver'));
    }

    public function test_quem_nao_e_administrador_nao_altera_nem_exclui_o_proprio_grupo(): void
    {
        $grupo = $this->grupo('Acessos', ...self::DE_GRUPOS);
        $this->operador()->assignRole($grupo);

        $this->put(route('admin.grupos.update', $grupo), ['name' => 'Acessos', 'permissoes' => ['grupo.ver']])->assertSessionHasErrors('permissoes');
        $this->delete(route('admin.grupos.destroy', $grupo))->assertSessionHas('error_html');
        Livewire::test(GrupoTable::class)->set('selected', [$grupo->id])->call('deleteSelected');
        $this->assertNotNull($grupo->fresh());
    }

    public function test_exclui_o_grupo_que_pode(): void
    {
        $this->operador(...[...self::DE_GRUPOS, 'noticia.ver']);
        $pelaTela = $this->grupo('Redação', 'noticia.ver');
        $pelaTabela = $this->grupo('Leitura', 'noticia.ver');

        $this->delete(route('admin.grupos.destroy', $pelaTela))->assertRedirect(route('admin.grupos.index'));
        Livewire::test(GrupoTable::class)->call('delete', $pelaTabela->id);
        $this->assertSame(0, Role::count());
    }

    public function test_listagem_resume_os_setores_e_escapa_o_nome(): void
    {
        $this->administrador();
        $this->grupo('<b>Redação</b>', 'noticia.ver');

        Livewire::test(GrupoTable::class)->assertSee('&lt;b&gt;Redação', false)->assertSee('Comunicação (1/4)')->assertDontSee('<strong><b>', false);
    }
}
