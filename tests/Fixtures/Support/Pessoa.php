<?php

namespace DynamikaSolucoesWeb\AdminBase\Tests\Fixtures\Support;

use Illuminate\Foundation\Auth\User;

class Pessoa extends User
{
    protected $fillable = ['id', 'name', 'is_admin', 'permissoes'];

    protected $casts = ['is_admin' => 'boolean', 'permissoes' => 'array'];

    public $timestamps = false;
}
