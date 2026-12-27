<?php

namespace DynamikaSolucoesWeb\AdminBase\Livewire\Concerns;

trait AvisaNaTela
{
    protected function avisarSucesso(string $titulo, string $texto): void
    {
        $this->dispatch('swal:success', ['title' => $titulo, 'text' => $texto]);
    }

    protected function avisarErro(string $titulo, string $texto): void
    {
        $this->dispatch('swal:error', ['title' => $titulo, 'text' => $texto]);
    }

    protected function avisarErroEmHtml(string $titulo, string $html): void
    {
        $this->dispatch('swal:error', ['title' => $titulo, 'html' => $html]);
    }

    protected function avisarAtencao(string $texto): void
    {
        $this->dispatch('swal:notify', ['title' => 'Ops!', 'text' => $texto]);
    }

    /** @return list<int|string> */
    protected function selecionadosOuAviso(): array
    {
        $ids = $this->getSelected();

        if (empty($ids)) {
            $this->avisarAtencao('Selecione ao menos um item.');
        }

        return $ids;
    }

    protected function pedirConfirmacaoDosSelecionados(): void
    {
        if ($ids = $this->selecionadosOuAviso()) {
            $this->dispatch('swal:confirm-delete', ['count' => count($ids)]);
        }
    }
}
