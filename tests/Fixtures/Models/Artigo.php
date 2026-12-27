<?php

namespace App\Models;

use DomainException;
use DynamikaSolucoesWeb\AdminBase\Models\Concerns\ColecoesDeMidia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Artigo extends Model implements HasMedia
{
    use ColecoesDeMidia, InteractsWithMedia, SoftDeletes;

    public $timestamps = false;

    protected $fillable = ['nome', 'slug', 'ativo'];

    protected $attributes = ['ativo' => true];

    protected static function booted(): void
    {
        static::deleting(fn (self $artigo) => $artigo->nome === 'Protegido' ? throw new DomainException('Protegido não sai.') : null);
    }

    public function scopeVisivelNoSite(Builder $consulta): void
    {
        $consulta->where('ativo', true);
    }
}
