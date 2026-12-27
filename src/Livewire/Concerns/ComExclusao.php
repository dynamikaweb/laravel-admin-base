<?php

namespace DynamikaSolucoesWeb\AdminBase\Livewire\Concerns;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

trait ComExclusao
{
    public function delete($id)
    {
        try {
            $this->authorize($this->recursoPermissao() . '.destroy');
            $this->excluirRegistro($this->registroDaLista($id) ?? throw (new ModelNotFoundException)->setModel($this->classeModel(), [$id]));
            $this->avisarSucesso('Excluído!', 'O registro foi removido com sucesso.');
        } catch (AuthorizationException) {
            $this->avisarErro('Acesso Negado!', 'Você não tem permissão para realizar esta exclusão.');
        } catch (DomainException $e) {
            $this->avisarErroEmHtml('Não permitido!', $e->getMessage());
        } catch (QueryException $e) {
            $this->avisarFalhaDoBanco($e);
        } catch (Throwable $e) {
            Log::error('Erro ao deletar: ' . $e->getMessage());
            $this->avisarErro('Erro!', 'Não foi possível excluir o registro.');
        }
    }

    protected function getListeners()
    {
        return array_merge(parent::getListeners() ?? [], ['triggerDelete' => 'delete']);
    }

    private function avisarFalhaDoBanco(QueryException $e): void
    {
        if ($this->temRegistrosLigados($e)) {
            $this->avisarErro('Não permitido!', 'Este registro está vinculado a outros registros e não pode ser removido.');

            return;
        }

        Log::error('Erro de banco ao deletar: ' . $e->getMessage());
        $this->avisarErro('Erro!', 'Ocorreu um erro de integridade no banco de dados.');
    }

    private function temRegistrosLigados(QueryException $e): bool
    {
        return in_array($e->getCode(), ['23503', '23001'], true)
            || ($e->getCode() === '23000' && (str_contains($e->getMessage(), '1451') || str_contains($e->getMessage(), 'FOREIGN KEY constraint failed')));
    }
}
