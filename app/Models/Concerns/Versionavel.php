<?php

namespace App\Models\Concerns;

use App\Models\Versao;

/**
 * Guarda o estado anterior a cada alteração na tabela versoes.
 *
 * Edições seguidas da mesma pessoa no mesmo item, dentro de 30 minutos, contam como uma só
 * (importante no editor palavra por palavra, em que cada ajuste regrava o XML inteiro).
 */
trait Versionavel
{
    public ?string $motivo = null;

    public static function bootVersionavel(): void
    {
        static::updating(function ($item) {
            if ($item->isDirty($item->versionaveis)) {
                $item->guardarVersao();
            }
        });
        static::saving(function ($item) {
            if (auth()->check() && $item->isDirty()) {
                $item->user_id = auth()->id();
            }
        });
    }

    public function versoes()
    {
        return $this->morphMany(Versao::class, 'versionavel')->latest('id');
    }

    public function guardarVersao(): void
    {
        $ultima = $this->versoes()->first();
        if ($this->motivo === null && $ultima && $ultima->motivo === null && auth()->check()
            && $ultima->user_id === auth()->id() && $ultima->created_at->gt(now()->subMinutes(30))) {
            return;
        }

        $this->versoes()->create([
            'dados' => array_intersect_key($this->getRawOriginal(), array_flip($this->versionaveis)),
            'motivo' => $this->motivo,
            'user_id' => auth()->id(),
        ]);
    }

    public function restaurarVersao(Versao $versao): void
    {
        $this->motivo = 'Antes de restaurar a versão de '.$versao->created_at->format('d/m/Y H:i');
        $this->setRawAttributes(array_merge(
            $this->getAttributes(),
            array_intersect_key($versao->dados, array_flip($this->versionaveis)),
        ));
        $this->save();
    }
}
