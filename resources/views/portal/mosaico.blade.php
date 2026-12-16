@extends('layouts.app')
@section('title', 'Portal')
@section('body-class', 'fundo-preto')
@section('content')
<div class="container pt-4">
  <h1 class="visually-hidden">Catalogadas</h1>
  <div class="d-flex flex-wrap gap-2 align-items-center justify-content-center mb-3" id="filtros">
    @foreach (['' => 'Todas', 'perfil-autora' => 'Autoras', 'perfil-autora-indireta' => 'Autoras indiretas', 'perfil-nomeada' => 'Nomeadas', 'perfil-outro' => 'Sem perfil'] as $classe => $rotulo)
      @php($n = $classe ? $registros->filter(fn ($r) => $r->classePerfil() === $classe)->count() : $registros->count())
      @if ($n)<button type="button" class="filtro-perfil {{ $classe }}" data-perfil="{{ $classe }}" aria-pressed="{{ $classe ? 'false' : 'true' }}">@if ($classe)<span class="bolinha"></span>@endif{{ $rotulo }} ({{ $n }})</button>@endif
    @endforeach
    <input type="search" class="form-control form-control-sm bg-black text-white border-secondary" style="width: 13rem" id="filtro-texto" placeholder="Filtrar por nome" aria-label="Filtrar por nome" data-bs-theme="dark">
  </div>
  <p class="text-center" id="nenhuma" hidden>Nenhuma catalogada com esse nome.</p>
  <div class="mosaico">
    @foreach ($registros as $registro)
      @php($frase = $registro->fraseDoMosaico())
      @php($t = mb_strlen($frase))
      <a class="{{ $registro->classePerfil() }} {{ $t > 95 ? 't3' : ($t <= 52 && crc32($registro->codigo) % 4 === 0 ? 't1' : 't2') }}" href="{{ route('catalogo.show', $registro) }}" data-nome="{{ App\Models\Registro::normalizar($registro->nome.' '.$frase) }}">{{ $frase }}<small>{{ implode(', ', array_filter([$registro->nome !== $frase ? $registro->nome : null, Str::lower(Str::before((string) $registro->perfil, ' em '))])) }}</small></a>
    @endforeach
  </div>
</div>
@endsection
@section('scripts')
<script>
(() => {
  const itens = [...document.querySelectorAll('.mosaico a')], texto = document.getElementById('filtro-texto');
  let perfil = '';
  const aplicar = () => {
    const t = texto.value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    itens.forEach(a => a.hidden = !((!perfil || a.classList.contains(perfil)) && a.dataset.nome.includes(t)));
    document.getElementById('nenhuma').hidden = itens.some(a => !a.hidden);
  };
  texto.addEventListener('input', aplicar);
  document.querySelectorAll('[data-perfil]').forEach(b => b.addEventListener('click', () => {
    perfil = b.dataset.perfil;
    document.querySelectorAll('[data-perfil]').forEach(x => x.setAttribute('aria-pressed', x === b));
    aplicar();
  }));
})();
</script>
@endsection
