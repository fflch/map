<a class="cartao {{ $registro->classePerfil() }}" href="{{ route('catalogo.show', $registro) }}">
  @if ($imagem = $registro->imagem())
    <div class="foto" style="background-image: url('{{ $imagem->url(400) }}')"></div>
  @else
    <div class="foto" aria-hidden="true">{{ $registro->ano ?? 'M.A.P.' }}</div>
  @endif
  <div class="corpo">
    <h2>{{ $registro->nome }}</h2>
    <p>{{ Str::limit($registro->campo('detalhamento_perfil') ?? $registro->campo('descricao_conteudo_documento'), 130) }}</p>
    @if ($registro->edicoes_count)<p class="mb-2"><i class="bi bi-file-earmark-text"></i> {{ $registro->edicoes_count === 1 ? 'Edição filológica' : $registro->edicoes_count.' edições filológicas' }}</p>@endif
    @unless ($registro->publicado)<p><span class="badge text-bg-warning">Oculta no portal</span></p>@endunless
    <div class="pe"><span><span class="bolinha"></span>{{ $registro->perfil ?? 'Sem perfil' }}</span><span>{{ $registro->ano }} · {{ $registro->codigo }}</span></div>
  </div>
</a>
