{{-- $arquivos, $campo: 'pagina' | 'pasta' | null --}}
<div class="miniaturas">
  @foreach ($arquivos as $arquivo)
    <div class="miniatura">
      <a class="img text-decoration-none" href="{{ $arquivo->url() }}" target="_blank" @if ($arquivo->ehImagem()) style="background-image: url('{{ $arquivo->url(400) }}')" @endif aria-label="Abrir {{ $arquivo->nome }}">@unless ($arquivo->ehImagem())<i class="bi bi-file-earmark"></i>@endunless</a>
      <div class="mb-1">{{ $arquivo->nome }} <span class="text-muted">({{ $arquivo->tamanhoLegivel() }})</span></div>
      <form method="POST" action="{{ route('arquivos.update', $arquivo) }}" class="mb-1">
        @csrf @method('PUT')
        @if ($campo === 'pagina')<label class="d-block">Página <input class="form-control form-control-sm" type="number" min="1" name="pagina" value="{{ $arquivo->pagina }}"></label>@endif
        @if ($campo === 'pasta')<label class="d-block">Pasta <input class="form-control form-control-sm" name="pasta" list="pastas" value="{{ $arquivo->pasta }}"></label>@endif
        <label class="d-block">Legenda <input class="form-control form-control-sm" name="legenda" value="{{ $arquivo->legenda }}"></label>
        <button class="btn btn-sm btn-link px-0">Salvar</button>
      </form>
      <form method="POST" action="{{ route('arquivos.destroy', $arquivo) }}" data-confirmar="Excluir {{ $arquivo->nome }}? Isto não pode ser desfeito.">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Excluir</button></form>
    </div>
  @endforeach
</div>
