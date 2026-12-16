<?php

namespace App\Models;

use App\Models\Concerns\Versionavel;
use App\Services\HtmlSeguro;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Pagina extends Model
{
    use Versionavel;

    protected $guarded = ['id'];

    protected array $versionaveis = ['titulo', 'conteudo', 'ordem', 'no_menu'];

    protected function casts(): array
    {
        return ['no_menu' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** O HTML é sempre limpo na gravação: qualquer pessoa logada pode editar páginas. */
    protected function conteudo(): Attribute
    {
        return Attribute::make(set: fn (?string $html) => app(HtmlSeguro::class)->limpar((string) $html));
    }
}
