@extends('layouts.app')
@section('title', $pagina->exists ? 'Editar '.$pagina->titulo : 'Nova página')
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">{{ $pagina->exists ? $pagina->titulo : 'Nova página' }}</h1></div></header>
<div class="container py-4">
  <form method="POST" action="{{ $pagina->exists ? route('paginas.update', $pagina) : route('paginas.store') }}" class="painel" id="form-pagina">
    @csrf @if ($pagina->exists) @method('PUT') @endif
    <div class="row g-3 mb-3">
      <div class="col-md-5"><label class="form-label fw-semibold" for="titulo">Título *</label><input class="form-control" id="titulo" name="titulo" value="{{ old('titulo', $pagina->titulo) }}" required></div>
      <div class="col-md-4"><label class="form-label fw-semibold" for="slug">Endereço</label><input class="form-control" id="slug" name="slug" value="{{ old('slug', $pagina->slug) }}" placeholder="gerado pelo título"></div>
      <div class="col-md-3"><label class="form-label fw-semibold" for="ordem">Ordem</label><input class="form-control" type="number" min="0" id="ordem" name="ordem" value="{{ old('ordem', $pagina->ordem) }}" required></div>
      <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="no_menu" name="no_menu" value="1" @checked(old('_token') ? old('no_menu') : $pagina->no_menu)><label class="form-check-label" for="no_menu">Mostrar no menu “O projeto”</label></div></div>
    </div>
    <div class="d-flex flex-wrap gap-1 mb-2" id="ferramentas">
      @foreach (['bold' => 'type-bold', 'italic' => 'type-italic', 'insertUnorderedList' => 'list-ul', 'insertOrderedList' => 'list-ol'] as $cmd => $icone)<button type="button" class="btn btn-sm btn-outline-dark" data-cmd="{{ $cmd }}" aria-label="{{ ['bold' => 'Negrito', 'italic' => 'Itálico', 'insertUnorderedList' => 'Lista', 'insertOrderedList' => 'Lista numerada'][$cmd] }}"><i class="bi bi-{{ $icone }}"></i></button>@endforeach
      <button type="button" class="btn btn-sm btn-outline-dark" data-cmd="formatBlock" data-valor="h2">Título</button>
      <button type="button" class="btn btn-sm btn-outline-dark" data-cmd="formatBlock" data-valor="p">Parágrafo</button>
      <button type="button" class="btn btn-sm btn-outline-dark" data-cmd="createLink" data-pergunta="Endereço do link">Link para um site</button>
      <button type="button" class="btn btn-sm btn-outline-map" data-seletor="imagem"><i class="bi bi-image"></i> Imagem</button>
      <button type="button" class="btn btn-sm btn-outline-map" data-seletor="arquivo"><i class="bi bi-paperclip"></i> Arquivo</button>
      <button type="button" class="btn btn-sm btn-dark ms-auto" id="ver-html" aria-pressed="false">Ver HTML</button>
    </div>
    <p class="form-text mt-0">Imagem e Arquivo abrem a Biblioteca, com o que já foi enviado. Também dá para arrastar arquivos do computador para o texto.</p>
    <div class="alert alert-danger py-2" id="erro-editor" role="alert" hidden></div>
    <div id="item-atual" hidden><div class="d-flex flex-wrap gap-2 align-items-center border bg-white p-2 mb-2 small"><span class="me-auto text-break" id="item-nome"></span>
      <button type="button" class="btn btn-sm btn-outline-map" id="item-trocar">Trocar arquivo</button><button type="button" class="btn btn-sm btn-outline-danger" id="item-remover">Tirar da página</button></div></div>
    <div class="form-control conteudo mw-100" id="visual" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Conteúdo" style="min-height: 22rem; max-height: 70vh; overflow: auto"></div>
    <textarea class="form-control font-monospace" id="conteudo-html" name="conteudo" rows="22" hidden aria-label="Conteúdo em HTML">{{ old('conteudo', $pagina->conteudo) }}</textarea>
    <div class="mt-3 d-flex gap-2"><button class="btn btn-map">Salvar</button><a class="btn btn-outline-secondary" href="{{ $pagina->exists ? route('paginas.show', $pagina) : route('paginas.index') }}">Cancelar</a></div>
  </form>
  @if ($pagina->exists)<form method="POST" action="{{ route('paginas.destroy', $pagina) }}" data-confirmar="Excluir a página {{ $pagina->titulo }}? Isto não pode ser desfeito.">@csrf @method('DELETE')<button class="btn btn-outline-danger">Excluir página</button></form>@endif
</div>
<div class="modal fade" id="seletor" tabindex="-1" aria-labelledby="seletor-titulo">
  <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title h4" id="seletor-titulo">Biblioteca</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body">
      <div class="alert alert-danger" id="sel-erro" role="alert" hidden></div>
      <div class="row g-2 align-items-end mb-3">
        <div class="col-md-5"><label class="form-label" for="sel-busca">Buscar pelo nome ou pela legenda</label><input class="form-control" type="search" id="sel-busca" autocomplete="off"></div>
        <div class="col-md-4"><label class="form-label" for="sel-pasta">Mostrar</label><select class="form-select" id="sel-pasta"><option value="">Todas as pastas</option><option value="*">Só os usados nesta página</option></select></div>
        <div class="col-md-3"><label class="btn btn-map w-100 mb-0"><i class="bi bi-upload"></i> Enviar do computador<input type="file" id="sel-enviar" class="visually-hidden" multiple></label></div>
      </div>
      <p class="small text-muted" id="sel-situacao" role="status"></p>
      <div class="miniaturas" id="sel-lista"></div>
      <button type="button" class="btn btn-outline-map mt-3" id="sel-mais" hidden>Mostrar mais</button>
    </div>
  </div></div>
</div>
@endsection
@section('scripts')
<script>window.BIBLIOTECA = {lista: @json(route('arquivos.lista')), enviar: @json(route('arquivos.store'))};</script>
<script src="{{ asset('js/pagina.js') }}?v={{ filemtime(public_path('js/pagina.js')) }}"></script>
@endsection
