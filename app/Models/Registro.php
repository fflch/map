<?php

namespace App\Models;

use App\Models\Concerns\Versionavel;
use App\Services\XmlMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Registro extends Model
{
    use SoftDeletes, Versionavel;

    protected $guarded = ['id'];

    protected array $versionaveis = ['codigo', 'nome', 'metadados', 'extras', 'chamada', 'referencia', 'publicado'];

    protected function casts(): array
    {
        return [
            'metadados' => 'array',
            'extras' => 'array',
            'publicado' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (Registro $registro) => $registro->sincronizarColunas());
    }

    public function getRouteKeyName(): string
    {
        return 'codigo';
    }

    public function edicoes()
    {
        return $this->hasMany(Edicao::class)->orderBy('ordem')->orderBy('id');
    }

    public function arquivos()
    {
        return $this->hasMany(Arquivo::class);
    }

    public function capa()
    {
        return $this->hasOne(Arquivo::class)->where('tipo', 'capa')->latestOfMany();
    }

    public function primeiroFacsimile()
    {
        return $this->hasOne(Arquivo::class)->ofMany(['edicao_id' => 'min', 'pagina' => 'min'], fn ($q) => $q
            ->where('tipo', 'facsimile')->whereHas('edicao', fn ($e) => $e->where('publicada', true)->whereNull('deleted_at')));
    }

    /** Imagem que representa a ficha: a capa enviada ou a primeira página da edição. */
    public function imagem(): ?Arquivo
    {
        return collect([$this->capa, $this->primeiroFacsimile])->first(fn ($a) => $a?->ehImagem());
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Anônimos só veem o que está publicado. */
    public function scopeVisivel(Builder $query): void
    {
        if (! auth()->check()) {
            $query->where('publicado', true);
        }
    }

    public function scopeBuscar(Builder $query, ?string $texto): void
    {
        foreach (preg_split('/\s+/', self::normalizar((string) $texto), -1, PREG_SPLIT_NO_EMPTY) as $termo) {
            $query->where('busca', 'like', '%'.addcslashes($termo, '%_\\').'%');
        }
    }

    public static function normalizar(string $texto): string
    {
        return mb_strtolower(Str::ascii(str_replace('ſ', 's', $texto)));
    }

    /** Valor de um campo do XML; '-' , vazio e zero dos campos numéricos contam como não preenchido. */
    public function campo(string $chave): ?string
    {
        $valor = trim((string) ($this->metadados[$chave] ?? ''));
        $zero = $valor === '0' && (str_starts_with($chave, 'total_') || in_array($chave, ['ano_escrita', 'idade_catalogada_documento']));

        return $valor === '' || $valor === '-' || $zero ? null : $valor;
    }

    /** Valor pronto para a página: escapado, com "\nl" (convenção do manual) virando quebra de linha. */
    public function campoHtml(string $chave): HtmlString
    {
        $valor = preg_replace('/\s*\\\\nl\s*/', "\n", (string) $this->campo($chave));
        $html = nl2br(e($valor));
        if ($this->campo($chave) && preg_match('#^https?://\S+$#', $valor)) {
            $html = '<a href="'.$html.'" rel="noopener" target="_blank">'.$html.'</a>';
        }

        return new HtmlString($html);
    }

    public function comoCitar(): string
    {
        return 'Paixão de Sousa, Maria Clara; Monte, Vanessa Martins do, et al. M.A.P. (Mulheres na América Portuguesa): '
            .$this->nome.', ficha '.$this->codigo.'. Universidade de São Paulo. Disponível em '.route('catalogo.show', $this).'. Acesso em '.now()->format('d/m/Y').'.';
    }

    public function sincronizarColunas(): void
    {
        $this->nome = $this->campo('nome_modernizado') ?: ($this->nome ?: 'Sem nome');
        $this->perfil = $this->campo('perfil_documental');
        $this->tipo_documento = $this->campo('tipo_documento');
        $this->arquivo_guarda = $this->campo('arquivo_guarda');
        $this->ano = preg_match('/\b(1[3-9]\d\d)\b/', (string) $this->campo('ano_escrita'), $m) ? (int) $m[1] : null;
        $this->montarBusca();
    }

    /** Índice textual: campos públicos da ficha + texto original e modernizado das edições. */
    public function montarBusca(): void
    {
        $partes = [$this->codigo, $this->nome, $this->referencia, $this->chamada];
        foreach (config('map.campos') as $chave => $campo) {
            if (empty($campo['interno'])) {
                $partes[] = $this->campo($chave);
            }
        }
        if ($this->exists) {
            foreach ($this->edicoes()->where('publicada', true)->get() as $edicao) {
                $partes[] = $edicao->titulo;
                $partes[] = $edicao->hiperedicao()->texto('diplomatica', false);
                $partes[] = $edicao->hiperedicao()->texto('modernizada', false);
            }
        }
        $this->busca = preg_replace('/\s+/', ' ', self::normalizar(implode(' ', array_filter($partes))));
    }

    /** Frase do mosaico: a escolhida pela equipe, o trecho de nomeação se for curto, ou o nome. */
    public function fraseDoMosaico(): string
    {
        $trecho = $this->campo('trecho_nomeacao');

        return $this->chamada ?: ($trecho && mb_strlen($trecho) <= 220 ? $trecho : $this->nome);
    }

    /** Classe CSS que dá a cor do perfil. */
    public function classePerfil(): string
    {
        return 'perfil-'.match ($this->perfil) {
            'Autora' => 'autora',
            'Autora indireta' => 'autora-indireta',
            'Nomeada em documento primário' => 'nomeada',
            default => 'outro',
        };
    }

    /** [longitude, latitude] do primeiro ponto válido: escrita, nascimento, morada. */
    public function ponto(): ?array
    {
        foreach (['point_escrita', 'point_nascimento', 'point_morada'] as $chave) {
            if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/', (string) $this->campo($chave), $m)
                && abs((float) $m[1]) <= 180 && abs((float) $m[2]) <= 90) {
                return [(float) $m[1], (float) $m[2]];
            }
        }

        return null;
    }

    /** Códigos citados em rede_documental, já como registros visíveis. */
    public function rede()
    {
        preg_match_all('/\[(\w+)\]/', (string) $this->campo('rede_documental'), $m);

        return self::visivel()->whereIn('codigo', $m[1])->orderBy('nome')->get(['id', 'codigo', 'nome']);
    }

    public function local(string $qual): ?string
    {
        return implode(', ', array_filter([$this->campo("unidade_menor_$qual"), $this->campo("unidade_maior_$qual")])) ?: null;
    }

    public function xml(?Edicao $edicao = null): string
    {
        return app(XmlMap::class)->exportar($this, $edicao, auth()->check());
    }

    /** Primeiro código livre depois do maior já usado (a faixa 5xx é da Coleção Especial do IEB). */
    public static function proximoCodigo(): string
    {
        $maior = (int) self::withTrashed()->where('codigo', '<', '0500')->whereRaw('length(codigo) = 4')->max('codigo');
        do {
            $codigo = str_pad((string) ++$maior, 4, '0', STR_PAD_LEFT);
        } while (self::withTrashed()->where('codigo', $codigo)->exists());

        return $codigo;
    }

    /** "Composto pelo id e pelas iniciais do nome da catalogada" (Manual de Descrição). */
    public static function codigoDeIniciais(string $codigoMap, string $nome): string
    {
        preg_match_all('/\b\pL/u', $nome, $m);

        return ltrim($codigoMap, '0').mb_strtoupper(Str::ascii(implode('', $m[0])));
    }

    /** Sugestões dos campos de tipo "lista": valores fixos + os já usados no catálogo. */
    public static function sugestoes(): array
    {
        $sugestoes = [];
        $todos = self::pluck('metadados');
        foreach (config('map.campos') as $chave => $campo) {
            if (($campo['tipo'] ?? null) === 'lista') {
                $sugestoes[$chave] = collect($campo['opcoes'] ?? [])->merge($todos->pluck($chave))
                    ->filter(fn ($v) => $v && $v !== '-' && mb_strlen($v) <= 150)->unique()->sort()->values();
            }
        }

        return $sugestoes;
    }
}
