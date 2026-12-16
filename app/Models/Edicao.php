<?php

namespace App\Models;

use App\Models\Concerns\Versionavel;
use App\Services\Hiperedicao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Edicao extends Model
{
    use SoftDeletes, Versionavel;

    protected $table = 'edicoes';

    protected $guarded = ['id'];

    protected array $versionaveis = ['titulo', 'creditos', 'ordem', 'publicada', 'xml'];

    private ?Hiperedicao $hiperedicao = null;

    protected function casts(): array
    {
        return ['camadas' => 'array', 'publicada' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Edicao $edicao) {
            if ($edicao->isDirty('xml')) {
                $edicao->hiperedicao = null;
                $h = $edicao->hiperedicao();
                $edicao->palavras = $h->contarPalavras();
                $edicao->paginas = $h->contarPaginas();
                $edicao->camadas = $h->camadasDisponiveis();
            }
        });
        // o texto das edições entra na busca da ficha
        static::saved(fn (Edicao $edicao) => $edicao->atualizarBusca());
        static::deleted(fn (Edicao $edicao) => $edicao->atualizarBusca());
    }

    private function atualizarBusca(): void
    {
        $registro = Registro::find($this->registro_id);
        if ($registro) {
            $registro->timestamps = false;
            $registro->montarBusca();
            $registro->saveQuietly();
        }
    }

    public function registro()
    {
        return $this->belongsTo(Registro::class)->withTrashed();
    }

    public function facsimiles()
    {
        return $this->hasMany(Arquivo::class)->where('tipo', 'facsimile')->orderBy('pagina');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisivel(Builder $query): void
    {
        if (! auth()->check()) {
            $query->where('publicada', true)->whereHas('registro', fn ($q) => $q->where('publicado', true)->whereNull('deleted_at'));
        }
    }

    public function hiperedicao(): Hiperedicao
    {
        return $this->hiperedicao ??= new Hiperedicao($this->xml);
    }
}
