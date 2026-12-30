<?php

namespace DynamikaSolucoesWeb\AdminBase\Http\Controllers;

use DynamikaSolucoesWeb\AdminBase\Contracts\AutorizaArquivos;
use DynamikaSolucoesWeb\AdminBase\Http\Requests\AlterarArquivoRequest;
use DynamikaSolucoesWeb\AdminBase\Http\Requests\EnviarArquivosRequest;
use DynamikaSolucoesWeb\AdminBase\Services\ArquivoService;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\DonoDeArquivos;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\LimiteDePixels;
use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\PaginaDeArquivos;
use DynamikaSolucoesWeb\Uploads\ImagemDoEditor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ControllerDeArquivos
{
    public function __construct(protected ArquivoService $arquivos, protected AutorizaArquivos $autorizacao)
    {
    }

    public function upload(EnviarArquivosRequest $request): JsonResponse
    {
        $this->arquivos->guardar($request->input('model_type'), (int) $request->input('model_id'), $request->input('collection'), $request->file('file_upload'));

        return response()->json(['success' => true]);
    }

    public function update(AlterarArquivoRequest $request): JsonResponse
    {
        $this->arquivos->alterar((int) $request->input('id'), $request->input('field'), $request->input('value'));

        return response()->json(['status' => 'success']);
    }

    public function delete(Request $request, $id): JsonResponse
    {
        $midia = $this->arquivos->encontrar((int) $id);

        abort_unless($this->autorizacao->podeAlterar($request->user(), $midia), 403, 'Você não tem permissão para excluir este arquivo.');

        $midia->delete();

        return response()->json(['status' => 'success']);
    }

    public function grid(Request $request)
    {
        $classe = DonoDeArquivos::daTela($request->input('model'));

        if (! DonoDeArquivos::classeValida($classe)) {
            return response()->json(['error' => 'Classe não encontrada'], 400);
        }

        $dono = $classe::findOrFail($request->input('id'));
        $colecao = (string) $request->input('collection');

        abort_unless($this->autorizacao->podeVer($request->user(), $dono, $colecao), 403, 'Você não tem permissão para ver estes arquivos.');

        return view('admin.commons._grid-arquivos', [
            'media' => $dono->getMedia($colecao),
            'collection' => $colecao,
            'busca' => $request->string('busca')->trim()->toString(),
            'aPartir' => max($request->integer('a_partir'), 0),
            'quantos' => max($request->integer('quantos', PaginaDeArquivos::POR_VEZ), 0),
        ]);
    }

    public function editorUpload(Request $request, ImagemDoEditor $imagens): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'max:' . config('uploads.max_size.image') * 1024, ...LimiteDePixels::regra()],
            'module' => 'nullable|string|alpha_dash',
        ], ['image.dimensions' => LimiteDePixels::mensagem()]);

        return response()->json($imagens->salvar($request->file('image'), $request->input('module')));
    }
}
