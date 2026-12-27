<?php

namespace DynamikaSolucoesWeb\AdminBase\Services;

use DynamikaSolucoesWeb\AdminBase\Contracts\PreparaArquivo;
use DynamikaSolucoesWeb\AdminBase\Enums\Colecao;
use DynamikaSolucoesWeb\Uploads\NomeArquivoMidia;
use Illuminate\Http\UploadedFile;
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
        $ordem = $dono->getMedia($colecao)->count();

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
            $midia->order_column = (int) $valor;
        } else {
            $midia->setCustomProperty($campo, $valor);
        }

        $midia->save();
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
