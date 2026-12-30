<?php

namespace DynamikaSolucoesWeb\AdminBase\Services;

use DynamikaSolucoesWeb\AdminBase\Contracts\PreparaArquivo;
use DynamikaSolucoesWeb\AdminBase\Enums\Colecao;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\PaginaDeArquivos;
use DynamikaSolucoesWeb\Uploads\NomeArquivoMidia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ArquivoService
{
    public function __construct(private PreparaArquivo $preparo)
    {
    }

    /**
     * @param class-string<\Illuminate\Database\Eloquent\Model> $classe
     * @param list<UploadedFile> $arquivos
     */
    public function guardar(string $classe, int $id, string $colecao, array $arquivos): void
    {
        $dono = $classe::findOrFail($id);
        $ordem = (int) $dono->getMedia($colecao)->max('order_column');

        foreach ($arquivos as $arquivo) {
            $arquivo = $this->preparo->preparar($arquivo, $dono, $colecao);

            NomeArquivoMidia::aplicar($dono->addMedia($arquivo), $arquivo)
                ->withCustomProperties($this->propriedades($arquivo, $colecao))
                ->setOrder(++$ordem)
                ->toMediaCollection($colecao);
        }
    }

    public function encontrar(int $id): Media
    {
        return $this->model()::findOrFail($id);
    }

    public function alterar(int $id, string $campo, mixed $valor): void
    {
        $midia = $this->encontrar($id);

        if ($campo === 'order_column') {
            $this->mover($midia, (int) $valor);

            return;
        }

        $midia->setCustomProperty($campo, $valor);
        $midia->save();
    }

    private function mover(Media $midia, int $posicao): void
    {
        DB::transaction(function () use ($midia, $posicao) {
            $irmaos = $midia->newQuery()
                ->where($midia->only('model_type', 'model_id', 'collection_name'))
                ->lockForUpdate()
                ->get();

            $ordem = PaginaDeArquivos::emOrdem($irmaos)->reject(fn (Media $irmao) => $irmao->is($midia))->values();
            $ordem->splice(max($posicao, 1) - 1, 0, [$midia]);

            $ordem->each(fn (Media $arquivo, int $indice) => $arquivo->update(['order_column' => $indice + 1]));
        });
    }

    /** @return class-string<Media> */
    private function model(): string
    {
        return config('media-library.media_model');
    }

    /** @return array<string, string> */
    private function propriedades(UploadedFile $arquivo, string $colecao): array
    {
        $temNomeNovo = NomeArquivoMidia::para($arquivo) !== null;
        $legenda = $temNomeNovo && $colecao !== Colecao::IMAGENS->value ? ['legenda' => pathinfo($arquivo->getClientOriginalName(), PATHINFO_FILENAME)] : [];

        return ['data_publicacao' => now()->format('Y-m-d')] + $legenda;
    }
}
