<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;

/** Número USP autorizado a entrar no sistema. Não se apaga: bloqueia-se. */
class Acesso extends Model
{
    protected $fillable = ['codpes', 'nome', 'bloqueado', 'user_id'];

    protected $casts = ['bloqueado' => 'boolean', 'codpes' => 'integer'];

    /** Números USP de SENHAUNICA_ADMINS no .env: sempre entram e não podem ser bloqueados aqui. */
    public static function doEnv(): array
    {
        return array_values(array_filter(
            array_map('strval', (array) config('senhaunica.admins', [])),
            fn ($c) => ctype_digit($c),
        ));
    }

    public static function permitido($codpes): bool
    {
        if (blank($codpes)) {
            return false;
        }

        if (in_array((string) $codpes, self::doEnv(), true)) {
            return true;
        }

        try {
            return self::where('codpes', $codpes)->where('bloqueado', false)->exists();
        } catch (QueryException $e) {
            report($e); // ex.: tabela ainda não migrada; vale só o .env, sem derrubar o site

            return false;
        }
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
