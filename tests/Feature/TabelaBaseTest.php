<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use App\Models\Artigo;
use App\Models\Comentario;
use DynamikaSolucoesWeb\AdminBase\Contracts\AutorDaAcao;
use DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Livewire\ArtigoTable;
use DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Livewire\ComentarioTable;
use DynamikaSolucoesWeb\AdminBase\Tests\TestCase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

class TabelaBaseTest extends TestCase
{
    public function test_cada_botao_aparece_so_para_quem_tem_a_permissao(): void
    {
        $artigo = $this->artigo();
        $this->entrar('artigo.show', 'artigo.edit');

        Livewire::test(ArtigoTable::class)
            ->assertSee(route('admin.artigos.show', $artigo), false)
            ->assertSee(route('admin.artigos.edit', $artigo), false)
            ->assertDontSee('confirmDelete(', false)
            ->assertDontSee('duplicateRecord(', false);
    }

    public function test_administrador_ve_todas_as_acoes_e_o_rotulo_de_cada_coluna(): void
    {
        $artigo = $this->artigo();
        $this->entrarComoAdmin();

        Livewire::test(ArtigoTable::class)
            ->assertSee("confirmDelete({$artigo->id})", false)
            ->assertSee("duplicateRecord({$artigo->id})", false)
            ->assertSee(route('artigos.show', ['id' => $artigo->id, 'slug' => 'primeiro']), false)
            ->assertSee('data-rotulo="Nome"', false)
            ->assertSee('Deletar Selecionados');
    }

    public function test_exclui_pela_linha(): void
    {
        $artigo = $this->artigo();
        $this->entrar('artigo.destroy');

        Livewire::test(ArtigoTable::class)->dispatch('triggerDelete', id: $artigo->id)->assertDispatched('swal:success');

        $this->assertSoftDeleted($artigo);
    }

    public function test_sem_permissao_nada_e_excluido(): void
    {
        $artigo = $this->artigo();
        $this->entrar('artigo.index');

        Livewire::test(ArtigoTable::class)->call('delete', $artigo->id)->assertDispatched('swal:error');
        Livewire::test(ArtigoTable::class)->set('selected', [(string) $artigo->id])->call('deleteSelected')->assertDispatched('swal:error');
        Livewire::test(ArtigoTable::class)->set('selected', [(string) $artigo->id])->call('confirmDeleteSelected')->assertNotDispatched('swal:confirm-delete');

        $this->assertNotSoftDeleted($artigo);
    }

    public function test_registro_fora_da_lista_nao_e_excluido_nem_duplicado(): void
    {
        $oculto = $this->artigo('Oculto');
        $this->entrar('artigo.destroy', 'artigo.store');

        Livewire::test(ArtigoTable::class)->call('delete', $oculto->id)->assertDispatched('swal:error');
        Livewire::test(ArtigoTable::class)->set('selected', [(string) $oculto->id])->call('deleteSelected');
        Livewire::test(ArtigoTable::class)->call('duplicateRecord', $oculto->id)->assertDispatched('swal:notify');

        $this->assertNotSoftDeleted($oculto);
        $this->assertSame(1, Artigo::count());
    }

    public function test_exclui_os_selecionados_e_diz_quais_ficaram(): void
    {
        $sai = $this->artigo();
        $fica = $this->artigo('Protegido');
        $this->entrar('artigo.destroy');

        Livewire::test(ArtigoTable::class)
            ->set('selected', [(string) $sai->id, (string) $fica->id])
            ->call('deleteSelected')
            ->assertDispatched('swal:error', fn ($evento, $dados) => str_contains($dados[0]['html'], '1 registro(s) removido(s)') && str_contains($dados[0]['html'], '<li>Protegido não sai.</li>'));

        $this->assertSoftDeleted($sai);
        $this->assertNotSoftDeleted($fica);
    }

    public function test_pede_confirmacao_com_a_quantidade_e_avisa_sem_selecao(): void
    {
        $artigo = $this->artigo();
        $this->entrar('artigo.destroy');

        Livewire::test(ArtigoTable::class)->set('selected', [(string) $artigo->id])->call('confirmDeleteSelected')
            ->assertDispatched('swal:confirm-delete', fn ($evento, $dados) => $dados[0]['count'] === 1);
        Livewire::test(ArtigoTable::class)->call('confirmDeleteSelected')->assertDispatched('swal:notify')->assertNotDispatched('swal:confirm-delete');
    }

    public function test_registro_com_outros_ligados_a_ele_nao_sai(): void
    {
        $pai = Comentario::create(['titulo' => 'Pai']);
        Comentario::create(['titulo' => 'Filho', 'pai_id' => $pai->id]);
        $this->entrar('comentario.destroy');

        Livewire::test(ComentarioTable::class)->call('delete', $pai->id)
            ->assertDispatched('swal:error', fn ($evento, $dados) => str_contains($dados[0]['text'], 'vinculado a outros registros'));

        $this->assertModelExists($pai);
    }

    public function test_duplica_com_nome_e_endereco_novos(): void
    {
        $artigo = $this->artigo();
        $this->entrar('artigo.store');

        Livewire::test(ArtigoTable::class)->call('duplicateRecord', $artigo->id)->assertDispatched('swal:success');

        $copia = Artigo::latest('id')->first();
        $this->assertSame('Primeiro (Cópia)', $copia->nome);
        $this->assertMatchesRegularExpression('/^primeiro-copia-[a-z0-9]{5}$/', $copia->slug);
    }

    public function test_exportacao_fica_registrada_com_o_autor_informado_pelo_sistema(): void
    {
        $this->entrar();
        $this->app->bind(AutorDaAcao::class, fn () => new class implements AutorDaAcao
        {
            public function nome(): string
            {
                return 'Suporte por Maria';
            }
        });

        Livewire::test(ArtigoTable::class)->call('registrarLogExportacao', 'Artigos', 'pdf', Artigo::class);

        $atividade = Activity::firstOrFail();
        $this->assertSame(['artigos', 'Exportou Dados', Artigo::class], [$atividade->log_name, $atividade->description, $atividade->subject_type]);
        $this->assertSame(['exportacao', 'pdf', 'Suporte por Maria'], [$atividade->getExtraProperty('tipo_acao'), $atividade->getExtraProperty('formato'), $atividade->getExtraProperty('causer_name')]);
    }
}
