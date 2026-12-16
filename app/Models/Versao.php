<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Versao extends Model
{
    protected $table = 'versoes';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['dados' => 'array'];
    }

    public function versionavel()
    {
        return $this->morphTo()->withoutGlobalScopes();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
