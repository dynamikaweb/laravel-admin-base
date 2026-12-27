<?php

namespace App\Http\Controllers\Admin;

class NoticiaController
{
    public function index(): string
    {
        return 'Noticia.index';
    }

    public function create(): string
    {
        return 'Noticia.create';
    }

    public function store(): string
    {
        return 'Noticia.store';
    }

    public function edit(): string
    {
        return 'Noticia.edit';
    }

    public function update(): string
    {
        return 'Noticia.update';
    }

    public function destroy(): string
    {
        return 'Noticia.destroy';
    }

    public function publicar(): string
    {
        return 'Noticia.publicar';
    }
}
