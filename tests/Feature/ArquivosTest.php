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

    public function test_altera_legenda_data_e_ordem(): void
    {
        $midia = $this->midia();
        $this->entrar('artigo.update');

        foreach (['legenda' => 'Nova', 'data_publicacao' => '2026-02-01', 'order_column' => '7'] as $campo => $valor) {
            $this->postJson('/admin/media/update', ['id' => $midia->id, 'field' => $campo, 'value' => $valor])->assertOk();
        }

        $midia->refresh();
        $this->assertSame(['Nova', '2026-02-01', 7], [$midia->getCustomProperty('legenda'), $midia->getCustomProperty('data_publicacao'), $midia->order_column]);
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
