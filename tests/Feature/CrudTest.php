<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use App\Models\Artigo;
use App\Models\Comentario;
use DynamikaSolucoesWeb\AdminBase\Services\CrudService;
use DynamikaSolucoesWeb\AdminBase\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CrudTest extends TestCase
{
    public function test_cadastra_so_o_que_o_formulario_validou(): void
    {
        $this->post('/admin/artigos', ['nome' => 'Novo', 'slug' => 'invadido'])->assertRedirect(route('admin.artigos.index'))->assertSessionHas('success');

        $this->assertSame(['Novo', null], [Artigo::first()->nome, Artigo::first()->slug]);
        $this->post('/admin/artigos', [])->assertSessionHasErrors('nome');
    }

    public function test_abre_e_altera(): void
    {
        $artigo = $this->artigo();

        $this->get('/admin/artigos')->assertSee('index: -');
        $this->get('/admin/artigos/create')->assertSee('create: -');
        $this->get("/admin/artigos/{$artigo->id}")->assertSee('show: Primeiro');
        $this->get("/admin/artigos/{$artigo->id}/edit")->assertSee('edit: Primeiro');
        $this->put("/admin/artigos/{$artigo->id}", ['nome' => 'Outro'])->assertRedirect(route('admin.artigos.show', $artigo));
        $this->assertSame('Outro', $artigo->fresh()->nome);
    }

    public function test_exclui_ou_diz_por_que_nao_pode(): void
    {
        [$sai, $fica] = [$this->artigo(), $this->artigo('Protegido')];

        $this->delete("/admin/artigos/{$sai->id}")->assertSessionHas('success');
        $this->delete("/admin/artigos/{$fica->id}")->assertSessionHas('error_html', 'Protegido não sai.');

        $this->assertSoftDeleted($sai);
        $this->assertNotSoftDeleted($fica);
    }

    public function test_lixeira_so_para_administrador(): void
    {
        $this->artigo()->delete();

        $this->get('/admin/artigos/lixeira')->assertForbidden();
        $this->entrar('artigo.trashed');
        $this->get('/admin/artigos/lixeira')->assertForbidden();
        $this->entrarComoAdmin();
        $this->get('/admin/artigos/lixeira')->assertOk()->assertSee('trashed: -1');
    }

    public function test_service_sem_lixeira_responde_404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        CrudService::para(Comentario::class)->getTrashed();
    }

    public function test_service_busca_o_que_esta_visivel_e_cria_o_registro_unico(): void
    {
        $service = CrudService::para(Artigo::class);
        $oculto = Artigo::create(['nome' => 'Rascunho', 'ativo' => false]);

        $this->assertTrue($service->primeiro()->is($oculto));
        $this->expectException(ModelNotFoundException::class);
        $service->findWhereAtivo($oculto->id);
    }
}
