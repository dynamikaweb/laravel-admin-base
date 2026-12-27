<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User;
use Spatie\Permission\Traits\HasRoles;

class Operador extends User
{
    use HasRoles;

    public $timestamps = false;

    protected $table = 'operadores';

    protected string $guard_name = 'admin';

    protected $fillable = ['name', 'email', 'is_admin', 'ativo'];

    protected $casts = ['is_admin' => 'boolean', 'ativo' => 'boolean'];
}
