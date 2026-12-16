<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Arquivo extends Model
{
    public const TIPOS = [
        'capa' => 'Imagem de capa',
        'facsimile' => 'Fac-símile (página)',
        'documento' => 'Documento / anexo',
    ];

    /** Larguras permitidas para as versões reduzidas. */
    public const LARGURAS = [400, 1000];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::deleted(function (Arquivo $arquivo) {
            Storage::delete([$arquivo->caminho, ...array_map($arquivo->caminhoReduzido(...), self::LARGURAS)]);
        });
    }

    public function registro()
    {
        return $this->belongsTo(Registro::class)->withTrashed();
    }

    public function edicao()
    {
        return $this->belongsTo(Edicao::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Grava um arquivo do disco no storage e cria o registro correspondente. */
    public static function guardar(string $origem, string $nome, array $dados): self
    {
        $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        $pasta = match (true) {
            ! empty($dados['registro_id']) => 'registros/'.$dados['registro_id'],
            default => 'biblioteca/'.Str::slug($dados['pasta'] ?? 'geral'),
        };
        $caminho = $pasta.'/'.Str::uuid().'.'.$extensao;
        $fluxo = fopen($origem, 'r');
        throw_unless(Storage::put($caminho, $fluxo), \RuntimeException::class, "Não foi possível gravar $nome no storage.");
        if (is_resource($fluxo)) {
            fclose($fluxo);
        }

        return self::create($dados + [
            'nome' => $nome,
            'caminho' => $caminho,
            'mime' => mime_content_type($origem) ?: 'application/octet-stream',
            'tamanho' => filesize($origem),
            'user_id' => auth()->id(),
        ]);
    }

    public function ehImagem(): bool
    {
        return in_array($this->mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
    }

    public function caminhoReduzido(int $largura): string
    {
        return "reduzidas/{$this->id}-{$largura}.jpg";
    }

    public function url(?int $largura = null): string
    {
        return route('arquivos.show', array_filter(['arquivo' => $this->id, 'nome' => $this->nome, 'l' => $largura]));
    }

    public function tamanhoLegivel(): string
    {
        return $this->tamanho >= 1048576
            ? number_format($this->tamanho / 1048576, 1, ',', '.').' MB'
            : number_format($this->tamanho / 1024, 0, ',', '.').' KB';
    }
}
