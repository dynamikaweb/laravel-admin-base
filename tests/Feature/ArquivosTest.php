<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Feature;

use App\Models\Artigo;
use DynamikaSolucoesWeb\AdminBase\Contracts\PreparaArquivo;
use DynamikaSolucoesWeb\AdminBase\Enums\Colecao;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\DonoDeArquivos;
use DynamikaSolucoesWeb\AdminBase\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ArquivosTest extends TestCase
{
    private function enviar(array $arquivos, string $colecao = Artigo::COLLECTION_DOCS, array $dados = []): TestResponse
    {
        return $this->postJson('/admin/media/upload', $dados + [
            'model_type' => Artigo::class,
            'model_id' => (Artigo::first() ?? $this->artigo())->id,
            'collection' => $colecao,
            'file_upload' => $arquivos,
        ]);
    }

    private function pdf(string $nome = 'Edital Nº 1.pdf', int $kb = 10): UploadedFile
    {
        return UploadedFile::fake()->create($nome, $kb, 'application/pdf');
    }

    private function midia(string $nome = 'edital.pdf'): Media
    {
        return $this->artigo()->addMedia(UploadedFile::fake()->create($nome, 1))->toMediaCollection(Artigo::COLLECTION_DOCS);
    }

    public function test_guarda_em_ordem_com_data_e_legenda(): void
    {
        $this->entrar('artigo.update');

        $this->enviar([$this->pdf(), $this->pdf('Anexo.pdf')])->assertOk();

        $midias = Artigo::first()->getMedia(Artigo::COLLECTION_DOCS);
        $this->assertSame([1, 2], $midias->pluck('order_column')->all());
        $this->assertSame(['Edital Nº 1', 'Anexo'], $midias->map->getCustomProperty('legenda')->all());
        $this->assertSame(now()->format('Y-m-d'), $midias[0]->getCustomProperty('data_publicacao'));
    }

    public function test_imagem_nao_ganha_legenda(): void
    {
        $this->entrar('artigo.update');

        $this->enviar([UploadedFile::fake()->image('IMG_1.jpg')], Artigo::COLLECTION_IMAGES)->assertOk();

        $this->assertNull(Media::first()->getCustomProperty('legenda'));
    }

    public function test_o_sistema_pode_preparar_o_arquivo_antes_de_guardar(): void
    {
        $this->entrar('artigo.update');
        $this->app->bind(PreparaArquivo::class, fn () => new class implements PreparaArquivo
        {
            public function preparar(mixed $arquivo, Model $dono, string $colecao): mixed
            {
                return UploadedFile::fake()->create("{$colecao}-preparado.pdf", 1, 'application/pdf');
            }
        });

        $this->enviar([$this->pdf()])->assertOk();

        $this->assertSame('documentos-preparado.pdf', Media::first()->file_name);
    }

    public static function recusados(): array
    {
        return [
            'extensao' => [fn () => [UploadedFile::fake()->create('x.php', 1, 'application/x-php')], 'documentos', 'extensões permitidas'],
            'pdf como imagem' => [fn () => [UploadedFile::fake()->create('x.pdf', 1, 'application/pdf')], 'imagens', 'imagem válida'],
            'grande demais' => [fn () => [UploadedFile::fake()->create('x.pdf', 51 * 1024, 'application/pdf')], 'documentos', '50mb'],
            'larga demais' => [fn () => [UploadedFile::fake()->image('x.jpg', 3001, 10)], 'imagens', '3000 pixels de largura.'],
            'colecao' => [fn () => [UploadedFile::fake()->image('x.jpg')], 'outra', 'coleção selecionada é inválida'],
            'muitos' => [fn () => array_fill(0, 11, UploadedFile::fake()->create('x.pdf', 1, 'application/pdf')), 'documentos', 'no máximo 10 arquivos'],
            'nenhum' => [fn () => [], 'documentos', 'selecionar pelo menos um'],
        ];
    }

    #[DataProvider('recusados')]
    public function test_recusa(callable $arquivos, string $colecao, string $motivo): void
    {
        $this->entrar('artigo.update');

        $resposta = $this->enviar($arquivos(), $colecao)->assertUnprocessable();

        $this->assertStringContainsString($motivo, $resposta->json('error'));
        $this->assertSame(0, Media::count());
    }

    public function test_limite_de_altura_e_opcional(): void
    {
        config(['uploads.max_height.image' => 20]);
        $this->entrar('artigo.update');

        $resposta = $this->enviar([UploadedFile::fake()->image('x.jpg', 10, 21)], Artigo::COLLECTION_IMAGES)->assertUnprocessable();

        $this->assertStringContainsString('3000 pixels de largura e 20 pixels de altura', $resposta->json('error'));
    }

    public function test_sem_permissao_ou_com_classe_invalida_nao_envia(): void
    {
        $this->entrar('artigo.show');
        $this->enviar([$this->pdf()])->assertForbidden();

        $this->entrarComoAdmin();
        $this->enviar([$this->pdf()], dados: ['model_type' => TestCase::class])->assertForbidden();
        $this->enviar([$this->pdf()], dados: ['model_type' => 'App\\Models\\Comentario'])->assertForbidden();
        $this->enviar([$this->pdf()], dados: ['model_id' => 999])->assertForbidden();
        $this->assertSame(0, Media::count());
    }

    /** @return array{Artigo, list<int>} */
    private function artigoComArquivos(int $quantos): array
    {
        $artigo = $this->artigo();
        $ids = array_map(fn (int $numero) => $artigo->addMedia(UploadedFile::fake()->create("arquivo-{$numero}.pdf", 1))
            ->withCustomProperties(['legenda' => "Licitação {$numero}"])->setOrder($numero)->toMediaCollection(Artigo::COLLECTION_DOCS)->id, range(1, $quantos));

        return [$artigo, $ids];
    }

    /** @return list<int> */
    private function idsNaOrdem(Artigo $artigo): array
    {
        return $artigo->fresh()->getMedia(Artigo::COLLECTION_DOCS)->sortBy('order_column')->pluck('id')->all();
    }

    private function lista(Artigo $artigo, array $consulta = []): TestResponse
    {
        return $this->get(route('admin.media.grid', $consulta + ['model' => DonoDeArquivos::paraTela($artigo), 'id' => $artigo->id, 'collection' => Artigo::COLLECTION_DOCS]))->assertOk();
    }

    public function test_mudar_a_posicao_empurra_os_outros(): void
    {
        [$artigo, [$a, $b, $c, $d]] = $this->artigoComArquivos(4);
        $outro = $artigo->addMedia(UploadedFile::fake()->image('x.jpg'))->setOrder(9)->toMediaCollection(Artigo::COLLECTION_IMAGES);
        $this->entrar('artigo.update');

        foreach ([[$d, 1, [$d, $a, $b, $c]], [$d, 3, [$a, $b, $d, $c]], [$a, 99, [$b, $d, $c, $a]], [$c, 0, [$c, $b, $d, $a]]] as [$id, $posicao, $ordem]) {
            $this->postJson('/admin/media/update', ['id' => $id, 'field' => 'order_column', 'value' => $posicao])->assertOk();
            $this->assertSame($ordem, $this->idsNaOrdem($artigo));
        }

        $this->assertSame([1, 2, 3, 4], $artigo->fresh()->getMedia(Artigo::COLLECTION_DOCS)->pluck('order_column')->sort()->values()->all());
        $this->assertSame(9, $outro->fresh()->order_column);
    }

    public function test_arquivo_novo_vai_para_o_fim_mesmo_depois_de_excluir(): void
    {
        [$artigo, $ids] = $this->artigoComArquivos(3);
        Media::find($ids[0])->delete();
        $this->entrar('artigo.update');

        $this->enviar([$this->pdf()])->assertOk();

        $this->assertSame([$ids[1], $ids[2], Media::max('id')], $this->idsNaOrdem($artigo));
    }

    public function test_lista_mostra_24_por_vez_e_busca_por_nome_ou_legenda(): void
    {
        [$artigo, $ids] = $this->artigoComArquivos(30);
        $this->entrar('artigo.show');

        $this->lista($artigo)->assertSee('24 de 30')->assertSee('Mostrar mais')->assertSee("media-row-{$ids[23]}\"", false)->assertDontSee("media-row-{$ids[24]}\"", false);
        $this->lista($artigo, ['a_partir' => 24])->assertSee('30 de 30')->assertDontSee('Mostrar mais')->assertDontSee("media-row-{$ids[23]}\"", false)->assertSee('name="order_column" min="1" value="25"', false);
        $this->lista($artigo, ['quantos' => 0])->assertSee('30 de 30')->assertSee("media-row-{$ids[0]}\"", false)->assertSee("media-row-{$ids[29]}\"", false);

        $this->lista($artigo, ['busca' => 'LICITACAO 27'])->assertSee('1 de 1 encontrados')->assertSee("media-row-{$ids[26]}\"", false)->assertSee('value="27"', false)->assertDontSee('arquivo-mover');
        $this->lista($artigo, ['busca' => 'arquivo-3.pdf'])->assertSee("media-row-{$ids[2]}\"", false);
        $this->lista($artigo, ['busca' => 'nada'])->assertSee('Nenhum arquivo encontrado.');
    }

    public function test_um_arquivo_so_nao_mostra_selecao_nem_ordem(): void
    {
        [$artigo] = $this->artigoComArquivos(1);
        $this->entrar('artigo.show');

        $this->lista($artigo)->assertDontSee('arquivo-marcar')->assertDontSee('arquivo-mover')->assertDontSee('order_column')->assertDontSee('1 de 1');
    }

    public function test_altera_legenda_data_e_ordem(): void
    {
        $midia = $this->midia();
        $this->entrar('artigo.update');

        foreach (['legenda' => 'Nova', 'data_publicacao' => '2026-02-01', 'order_column' => '7'] as $campo => $valor) {
            $this->postJson('/admin/media/update', ['id' => $midia->id, 'field' => $campo, 'value' => $valor])->assertOk();
        }

        $midia->refresh();
        $this->assertSame(['Nova', '2026-02-01', 1], [$midia->getCustomProperty('legenda'), $midia->getCustomProperty('data_publicacao'), $midia->order_column]);
    }

    public static function alteracoesInvalidas(): array
    {
        return [['file_name', 'x.php', 'field'], ['legenda', str_repeat('a', 151), 'value'], ['data_publicacao', 'ontem à tarde', 'value'], ['order_column', '-1', 'value'], [['legenda'], 'x', 'field']];
    }

    #[DataProvider('alteracoesInvalidas')]
    public function test_recusa_alteracao(string|array $campo, string $valor, string $erro): void
    {
        $midia = $this->midia();
        $this->entrar('artigo.update');

        $this->postJson('/admin/media/update', ['id' => $midia->id, 'field' => $campo, 'value' => $valor])->assertJsonValidationErrors($erro);
    }

    public function test_exclui_o_arquivo_so_com_permissao(): void
    {
        $midia = $this->midia();
        $caminho = $midia->getPathRelativeToRoot();

        $this->entrar('artigo.show');
        $this->deleteJson("/admin/media/{$midia->id}")->assertForbidden();
        $this->postJson('/admin/media/update', ['id' => $midia->id, 'field' => 'legenda', 'value' => 'x'])->assertForbidden();

        $this->entrar('artigo.update');
        $this->deleteJson("/admin/media/{$midia->id}")->assertOk();
        Storage::disk('public')->assertMissing($caminho);
    }

    #[DataProvider('icones')]
    public function test_lista_mostra_qualquer_tipo_de_arquivo(string $nome, string $icone): void
    {
        $midia = $this->midia($nome);
        $consulta = http_build_query(['model' => DonoDeArquivos::paraTela($midia->model), 'id' => $midia->model_id, 'collection' => 'documentos']);
        $this->entrar('artigo.show');

        $this->get("/admin/media/grid?{$consulta}")->assertOk()->assertSee($icone, false)->assertSee("media-row-{$midia->id}", false);

        $this->entrar();
        $this->get("/admin/media/grid?{$consulta}")->assertForbidden();
    }

    public static function icones(): array
    {
        return [['a.pdf', 'fa-file-pdf'], ['a.docx', 'fa-file-word'], ['a.csv', 'fa-file-excel'], ['a.rar', 'fa-file-archive'], ['a.odt', 'fa-file-alt'], ['a.txt', 'fa-file-alt']];
    }

    public function test_lista_de_classe_invalida_e_recusada(): void
    {
        $this->entrarComoAdmin();

        $this->getJson('/admin/media/grid?model=DynamikaSolucoesWeb--AdminBase--Tests--Fixtures--Pessoa&id=1&collection=documentos')->assertBadRequest();
    }

    public function test_imagem_do_editor(): void
    {
        $this->entrar();

        $url = $this->postJson('/admin/media/editor-upload', ['image' => UploadedFile::fake()->image('a.png'), 'module' => 'artigo'])->assertOk()->json();
        $this->assertStringContainsString('/editor/artigo/', $url);
        $this->postJson('/admin/media/editor-upload', ['image' => $this->pdf()])->assertJsonValidationErrors('image');
        $this->postJson('/admin/media/editor-upload', ['image' => UploadedFile::fake()->image('a.png'), 'module' => '../fora'])->assertJsonValidationErrors('module');
    }

    public function test_tipo_e_extensoes_de_cada_colecao(): void
    {
        $this->assertSame(['image', 'audio', 'video', 'file', 'file'], array_map(Colecao::tipoDe(...), ['imagens', 'audios', 'videos', 'documentos', 'anexo']));
        $this->assertSame(['image/*', 'application/*'], [Colecao::aceitaNoNavegador('imagens'), Colecao::aceitaNoNavegador('documentos')]);
        $this->assertContains('pdf', Colecao::extensoes('documentos'));
    }
}
