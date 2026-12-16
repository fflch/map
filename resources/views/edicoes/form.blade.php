@extends('layouts.app')
@section('title', 'Editar '.$edicao->titulo)
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">{{ $edicao->titulo }}</h1><p class="sub mb-0">{{ $edicao->registro->nome }}, ficha {{ $edicao->registro->codigo }}. <a href="{{ route('edicoes.show', $edicao) }}">Ver a edição</a></p></div></header>
<div class="container py-4">
  <form method="POST" action="{{ route('edicoes.update', $edicao) }}" class="painel row g-3 mx-0">
    @csrf @method('PUT')
    <div class="col-md-9"><label class="form-label fw-semibold" for="titulo">Título *</label><input class="form-control" id="titulo" name="titulo" value="{{ old('titulo', $edicao->titulo) }}" required></div>
    <div class="col-md-3"><label class="form-label fw-semibold" for="ordem">Ordem na ficha</label><input class="form-control" type="number" min="1" id="ordem" name="ordem" value="{{ old('ordem', $edicao->ordem) }}" required></div>
    <div class="col-12"><label class="form-label fw-semibold" for="creditos">Créditos da edição</label><textarea class="form-control" id="creditos" name="creditos" rows="2">{{ old('creditos', $edicao->creditos) }}</textarea></div>
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="publicada" name="publicada" value="1" @checked(old('_token') ? old('publicada') : $edicao->publicada)><label class="form-check-label fw-semibold" for="publicada">Publicada</label></div></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-map">Salvar</button><a class="btn btn-outline-map" href="{{ route('edicoes.xml', $edicao) }}">Editar ou trocar o XML</a></div>
  </form>
  <h2>Fac-símiles</h2>
  <div class="painel">
    <p>O texto tem {{ $edicao->paginas }} {{ $edicao->paginas === 1 ? 'página' : 'páginas' }} e há {{ $edicao->facsimiles->count() }} {{ $edicao->facsimiles->count() === 1 ? 'imagem' : 'imagens' }}. O número da página põe cada imagem ao lado do texto correspondente.</p>
    @include('partials.arquivos', ['arquivos' => $edicao->facsimiles, 'campo' => 'pagina'])
    <form method="POST" action="{{ route('arquivos.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end mt-2">
      @csrf<input type="hidden" name="edicao_id" value="{{ $edicao->id }}"><input type="hidden" name="tipo" value="facsimile">
      <div class="col-md-9"><label class="form-label" for="imagens">Imagens das páginas (entram em ordem pelo nome do arquivo)</label><input class="form-control" type="file" id="imagens" name="arquivos[]" accept="image/*" multiple required></div>
      <div class="col-md-3"><button class="btn btn-outline-map w-100">Enviar imagens</button></div>
    </form>
  </div>
  <form method="POST" action="{{ route('edicoes.destroy', $edicao) }}" data-confirmar="Mandar esta edição para a lixeira?">@csrf @method('DELETE')<button class="btn btn-outline-danger">Mandar edição para a lixeira</button></form>
</div>
@endsection
