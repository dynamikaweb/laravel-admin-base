<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use App\Models\Artigo;
use DynamikaSolucoesWeb\AdminBase\Support\Formulario\Campo;
use DynamikaSolucoesWeb\AdminBase\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

class TelasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['request']->setLaravelSession($this->app['session.store']);
    }

    private function desenhar(string $blade, array $dados = [], array $erros = []): string
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag($erros)));

        return Blade::render($blade, $dados);
    }

    public function test_campo_com_rotulo_valor_e_erro(): void
    {
        $html = $this->desenhar('<x-admin.form.input name="itens[0][nome]" label="Nome" :value="$valor" />', ['valor' => '<b>'], ['itens.0.nome' => 'Obrigatório']);

        $this->assertStringContainsString('<label for="itens[0][nome]" class="form-label ">Nome</label>', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
        $this->assertStringContainsString('is-invalid', $html);
        $this->assertStringContainsString('Obrigatório', $html);
    }

    public function test_todos_os_campos_aparecem(): void
    {
        $html = $this->desenhar(<<<'BLADE'
            <x-admin.form.select name="a" pesquisavel><option>1</option></x-admin.form.select>
            <x-admin.form.switch name="b" :checked="true" />
            <x-admin.form.textarea name="c">texto</x-admin.form.textarea>
            <x-admin.form.date name="d" :config="['format' => 'DD/MM/YYYY']" />
            <x-admin.form.color name="e" value="#ABC" />
            <x-admin.form.file name="f" :config="['uploadUrl' => '/x']" />
            <x-admin.form.button label="Salvar" theme="info" type="submit" />
            <x-admin.text-editor name="g" value="<p>oi</p>" alinhamento />
            <x-admin.card title="Dados" collapsible="collapsed">corpo</x-admin.card>
            <x-admin.modal id="m" title="Aviso">corpo</x-admin.modal>
            <x-admin.badge-sim-nao :valor="true" />
            <x-admin.multi-checkbox title="Dias" attribute="dias" :options="[1 => 'Seg', 2 => 'Ter']" :selected="[2]" />
        BLADE);

        foreach (['data-admin-select', 'checked', '>texto</textarea>', 'd\/m\/Y', '#aabbcc', 'data-admin-upload-enviar', 'btn-info', '&quot;alinhamento&quot;:true', '&lt;p&gt;oi', 'collapsed-card', 'id="m-titulo"', 'text-bg-success', 'check_dias_2'] as $trecho) {
            $this->assertStringContainsString($trecho, $html);
        }
    }

    public function test_linhas_repetidas_com_nome_acessivel_e_modelo_para_novas(): void
    {
        $html = $this->desenhar('<x-admin.multiple-input name="fones" :columns="$colunas" :data="$dados" />', [
            'colunas' => [['name' => 'numero', 'title' => 'Número', 'type' => 'input'], ['name' => 'ativo', 'title' => 'Ativo', 'type' => 'checkbox']],
            'dados' => [['numero' => '3000', 'ativo' => 1]],
        ], ['fones.0.numero' => 'Número inválido']);

        $this->assertStringContainsString('name="fones[0][numero]"', $html);
        $this->assertStringContainsString('name="fones[REPLACE_INDEX][numero]"', $html);
        $this->assertStringContainsString('aria-label="Número"', $html);
        $this->assertStringContainsString('Número inválido', $html);
    }

    public function test_cabecalho_mostra_so_os_botoes_com_rota_e_a_lixeira_ao_administrador(): void
    {
        $blade = '<x-admin.crud-header title="Artigos" routeName="admin.artigos" :modelId="5" :showButtons="[\'list\', \'edit\', \'trashed\', \'delete\', \'outro\']" />';

        $this->entrar();
        $comum = $this->desenhar($blade);
        $this->assertStringContainsString(route('admin.artigos.edit', 5), $comum);
        $this->assertStringContainsString("confirmDeleteForm('5')", $comum);
        $this->assertStringNotContainsString('Lixeira', $comum);
        $this->assertStringNotContainsString('Incluir', $comum);

        $this->entrarComoAdmin();
        $this->assertStringContainsString(route('admin.artigos.trashed'), $this->desenhar($blade));
    }

    public function test_cabecalho_em_rota_aninhada_leva_os_parametros_do_pai(): void
    {
        Route::get('pais/{pai}/itens/{item}/editar', fn () => '')->name('itens.edit');
        Route::delete('pais/{pai}/itens/{item}', fn () => '')->name('itens.destroy');
        Route::getRoutes()->refreshNameLookups();

        $html = $this->desenhar('<x-admin.crud-header title="Item" routeName="itens" :routeParams="[3]" :modelId="9" :showButtons="[\'edit\', \'delete\']" />');

        $this->assertStringContainsString('/pais/3/itens/9/editar"', $html);
        $this->assertStringContainsString('/pais/3/itens/9"', $html);
    }

    public function test_formulario_de_arquivos_traz_limites_e_a_lista(): void
    {
        $artigo = $this->artigo();
        $artigo->addMedia(UploadedFile::fake()->create('ata.odt', 1))->toMediaCollection(Artigo::COLLECTION_DOCS);

        $html = $this->desenhar("@include('admin.commons._form-arquivos', ['collection' => 'documentos'])@stack('js')", ['model' => $artigo->fresh()]);

        $this->assertStringContainsString('accept="application/*"', $html);
        $this->assertStringContainsString('&quot;maxFileCount&quot;:10', $html);
        $this->assertStringContainsString('ata.odt', $html);
        $this->assertStringContainsString('model=App--Models--Artigo', $html);
    }

    public function test_senha_e_exportacao(): void
    {
        $this->assertStringContainsString('id="senha-gerar"', $this->desenhar("@include('admin.commons._campos-senha')"));
        $this->assertFileExists(view()->getFinder()->find('admin.commons.export-button'));
    }

    public function test_tela_do_sistema_vale_mais_que_a_do_pacote(): void
    {
        $pasta = sys_get_temp_dir() . '/admin-base-' . uniqid();
        mkdir("{$pasta}/components/admin", recursive: true);
        file_put_contents("{$pasta}/components/admin/card.blade.php", 'cartão do sistema');
        view()->getFinder()->prependLocation($pasta);

        try {
            $this->assertSame('cartão do sistema', trim($this->desenhar('<x-admin.card />')));
        } finally {
            unlink("{$pasta}/components/admin/card.blade.php");
            array_map(rmdir(...), ["{$pasta}/components/admin", "{$pasta}/components", $pasta]);
        }
    }

    public function test_formato_da_data(): void
    {
        $this->assertSame(['dateFormat' => 'd/m/Y', 'time_24hr' => true], array_intersect_key(Campo::formatoFlatpickr('DD/MM/YYYY'), ['dateFormat' => 1, 'time_24hr' => 1]));
        $this->assertTrue(Campo::formatoFlatpickr('HH:mm')['noCalendar']);
    }

    public function test_sistema_que_troca_as_pastas_de_telas_continua_achando_as_do_pacote(): void
    {
        View::getFinder()->setPaths(config('view.paths'));
        View::getFinder()->flush();

        $this->assertTrue(View::exists('admin.commons._grid-arquivos'));
    }
}
