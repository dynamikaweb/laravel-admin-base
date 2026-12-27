<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use App\Models\Artigo;
use DynamikaSolucoesWeb\AdminBase\Livewire\LixeiraTable;
use DynamikaSolucoesWeb\AdminBase\Support\Lixeira;
use DynamikaSolucoesWeb\AdminBase\Tests\TestCase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

class LixeiraTest extends TestCase
{
    private function tabela(): Testable
    {
        return Livewire::test('lixeira-table', ['modelPath' => Artigo::class, 'routePrefix' => 'artigos', 'extraColumns' => ['Nome' => 'nome']]);
    }

    private function excluido(string $nome = 'Antigo'): Artigo
    {
        return tap($this->artigo($nome))->delete();
    }

    public function test_mantem_o_nome_do_componente_e_mostra_so_o_excluido(): void
    {
        $this->artigo('Vigente');
        $this->excluido();
        $this->entrarComoAdmin();

        $this->assertInstanceOf(LixeiraTable::class, $this->tabela()->instance());
        $this->tabela()->assertSee('Antigo')->assertDontSee('Vigente')->assertSee('há mais de')->assertSee('Em 30 dias');
    }

    public function test_sem_prazo_a_limpeza_e_manual(): void
    {
        config(['lixeira.dias' => 0]);
        $this->excluido();
        $this->entrarComoAdmin();

        $this->assertNull(Lixeira::saiEm(now()));
        $this->tabela()->assertSee('Manual')->assertDontSee('há mais de');
    }

    public function test_restaura_e_exclui_de_vez(): void
    {
        [$volta, $sai] = [$this->excluido('Volta'), $this->excluido('Sai')];
        $this->entrarComoAdmin();

        $this->tabela()->call('restore', $volta->id)->assertDispatched('swal:success');
        $this->tabela()->call('delete', $sai->id)->assertDispatched('swal:confirm-single-delete')->dispatch('execute-single-delete')->assertDispatched('swal:success');

        $this->assertNotSoftDeleted($volta);
        $this->assertModelMissing($sai);
    }

    public function test_selecionados(): void
    {
        $restaurados = [$this->excluido('A'), $this->excluido('B')];
        $apagado = $this->excluido('C');
        $vigente = $this->artigo('Vigente');
        $this->entrarComoAdmin();

        $this->tabela()->set('selected', array_map(fn ($a) => (string) $a->id, $restaurados))->call('restoreSelected');
        $this->tabela()->set('selected', [(string) $apagado->id, (string) $vigente->id])->call('forceDeleteSelected');

        array_map(fn ($a) => $this->assertNotSoftDeleted($a), $restaurados);
        $this->assertModelMissing($apagado);
        $this->assertModelExists($vigente);
    }

    public function test_so_administrador_mexe_na_lixeira(): void
    {
        $artigo = $this->excluido();
        $this->entrar('artigo.destroy');

        foreach (['restore', 'delete'] as $acao) {
            $this->tabela()->call($acao, $artigo->id)->assertDispatched('swal:error');
        }

        foreach (['restoreSelected', 'confirmDeleteSelected', 'forceDeleteSelected', 'executeDelete'] as $acao) {
            $this->tabela()->set('selected', [(string) $artigo->id])->call($acao)->assertDispatched('swal:error');
        }

        $this->assertSoftDeleted($artigo);
    }

    public function test_o_navegador_nao_troca_o_model(): void
    {
        $this->entrarComoAdmin();
        $this->expectException(CannotUpdateLockedPropertyException::class);

        $this->tabela()->set('modelPath', 'App\\Models\\Comentario');
    }
}
