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
      <button type="button" class="btn btn-sm btn-outline-dark" data-cmd="createLink" data-pergunta="Endereço do link">Link</button>
      <button type="button" class="btn btn-sm btn-outline-dark" data-cmd="insertImage" data-pergunta="Endereço da imagem (envie antes na Biblioteca)">Imagem</button>
      <button type="button" class="btn btn-sm btn-dark ms-auto" id="ver-html" aria-pressed="false">Ver HTML</button>
    </div>
    <div class="form-control conteudo mw-100" id="visual" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Conteúdo" style="min-height: 22rem; max-height: 70vh; overflow: auto"></div>
    <textarea class="form-control font-monospace" id="conteudo-html" name="conteudo" rows="22" hidden aria-label="Conteúdo em HTML">{{ old('conteudo', $pagina->conteudo) }}</textarea>
    <div class="mt-3 d-flex gap-2"><button class="btn btn-map">Salvar</button><a class="btn btn-outline-secondary" href="{{ $pagina->exists ? route('paginas.show', $pagina) : route('paginas.index') }}">Cancelar</a></div>
  </form>
  @if ($pagina->exists)<form method="POST" action="{{ route('paginas.destroy', $pagina) }}" data-confirmar="Excluir a página {{ $pagina->titulo }}? Isto não pode ser desfeito.">@csrf @method('DELETE')<button class="btn btn-outline-danger">Excluir página</button></form>@endif
</div>
@endsection
@section('scripts')
<script>
(() => {
  const visual = document.getElementById('visual'), html = document.getElementById('conteudo-html'), alternar = document.getElementById('ver-html');
  // o HTML guardado já foi limpo no servidor; o digitado agora é lido num documento inerte e limpo ao salvar
  const carregar = () => {
    const doc = new DOMParser().parseFromString(html.value, 'text/html');
    doc.querySelectorAll('script, iframe, object, embed').forEach(e => e.remove());
    doc.querySelectorAll('*').forEach(e => [...e.attributes].forEach(a => /^on|^srcdoc$/i.test(a.name) && e.removeAttribute(a.name)));
    visual.replaceChildren(...doc.body.childNodes);
  };
  const guardar = () => { if (html.hidden) html.value = visual.innerHTML; };
  carregar();
  document.getElementById('ferramentas').addEventListener('mousedown', e => e.preventDefault());
  document.getElementById('ferramentas').addEventListener('click', e => {
    const b = e.target.closest('[data-cmd]');
    if (!b || !html.hidden) return;
    const valor = b.dataset.pergunta ? prompt(b.dataset.pergunta) : b.dataset.valor;
    if (b.dataset.pergunta && !valor) return;
    document.execCommand(b.dataset.cmd, false, valor);
  });
  alternar.addEventListener('click', () => {
    html.hidden ? guardar() : carregar();
    html.hidden = !html.hidden; visual.hidden = !visual.hidden;
    alternar.setAttribute('aria-pressed', !html.hidden);
  });
  document.getElementById('form-pagina').addEventListener('submit', guardar);
})();
</script>
@endsection
