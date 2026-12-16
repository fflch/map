@extends('layouts.app')
@section('title', $titulo)
@section('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/codemirror@5.65.16/lib/codemirror.css" integrity="sha384-bsaAhvdduZPAwUb7RRLRvDgtEtOsggrgjkr/EjPO1i/vdoi+DmdLaG79UOt6M5hD" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/codemirror@5.65.16/addon/dialog/dialog.css" integrity="sha384-md19vSE9P4AgqWc2VTrqi+l5aPSvW1m6Fojz+kEpMvFCgZfSY7TB8vcUp6o6ncKU" crossorigin="anonymous">
@endsection
@section('content')
<header class="faixa py-3"><div class="container"><h1 class="h2 mb-0">{{ $titulo }}</h1></div></header>
<div class="container-fluid px-lg-5 py-3">
  <form method="POST" action="{{ $acao }}" id="form-xml">
    @csrf @method('PUT')
    <input type="hidden" name="assinatura" value="{{ old('assinatura', $assinatura) }}">
    <div class="barra-xml d-flex flex-wrap gap-2 align-items-center py-2 mb-2">
      <button class="btn btn-map">Salvar XML</button><a class="btn btn-outline-secondary" href="{{ $voltar }}">Cancelar</a>
      <label class="btn btn-outline-map mb-0"><i class="bi bi-upload"></i> Trocar pelo conteúdo de um arquivo<input type="file" id="do-arquivo" accept=".xml" hidden></label>
      <div class="btn-group" role="group" aria-label="Modo de edição">
        <button type="button" class="btn btn-outline-dark" data-modo="visual"><i class="bi bi-ui-checks"></i> Visual</button>
        <button type="button" class="btn btn-outline-dark" data-modo="codigo"><i class="bi bi-code-slash"></i> Código</button>
      </div>
      <span class="small text-muted">Nada é gravado até clicar em Salvar XML. A versão anterior fica no histórico.</span>
    </div>
    <div class="alert alert-warning" id="erro-visual" role="alert" hidden></div>
    <div id="visual" hidden></div>
    <div id="codigo">
      <p class="small text-muted mb-2">Ctrl+F busca. Campo com “-” é campo vazio. O sistema confere o XML antes de gravar.</p>
      <label class="visually-hidden" for="xml">XML</label>
      <textarea class="form-control font-monospace" id="xml" name="xml" rows="28" spellcheck="false">{{ $xml }}</textarea>
    </div>
  </form>
</div>
@endsection
@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.16/lib/codemirror.js" integrity="sha384-/WlgLpnUCi+5eS6SnLPKTwRY0l8X4TxBIroMKS0KpFjlFoST+ZbSMKqTpgS24m8i" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.16/mode/xml/xml.js" integrity="sha384-KX/+LdYWr3JcKfT7HK55DC3oPVJwnJSympb1qoO14sxVDtDIg+xHPVLltqJEbitI" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.16/addon/dialog/dialog.js" integrity="sha384-FV8vL89nnU1VWPuHBUuUYCYWH8ozli0A7PAY8C7CJd4oRDnQZ80UNPQjXcRp6mfq" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.16/addon/search/searchcursor.js" integrity="sha384-Fb0JQymUnTS6/ObRqQC2jFewjRP/5GdhVYdNSrgR5LhWLaTDi2OPvCRqoJlRGrDm" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.16/addon/search/search.js" integrity="sha384-YOqVmw4q7LIontAg+aAO3ue2A9YlY53lFxQyY4JnsmE1/Wdv4NEvyMa04z7nffwb" crossorigin="anonymous"></script>
<script src="{{ asset('js/xml-visual.js') }}?v={{ filemtime(public_path('js/xml-visual.js')) }}"></script>
<script>
(() => {
  const area = document.getElementById('xml'), visual = document.getElementById('visual'), codigo = document.getElementById('codigo'), erro = document.getElementById('erro-visual');
  const editor = window.CodeMirror ? CodeMirror.fromTextArea(area, {mode: 'xml', lineNumbers: true, lineWrapping: true, indentUnit: 2}) : null;
  const ler = () => editor ? editor.getValue() : area.value;
  const gravar = t => { if (editor) { editor.setValue(t); editor.save(); } else area.value = t; };
  let alterado = false, modo = 'codigo';
  const v = XmlVisual(visual, @json($visual), () => { alterado = true; });

  // sem alteração no visual, o código fica exatamente como estava
  const sincronizar = () => { if (modo === 'visual' && v.alterado()) gravar(v.texto()); };
  const mostrar = novo => {
    sincronizar();
    erro.hidden = true;
    if (novo === 'visual') {
      const problema = v.carregar(ler());
      if (problema) {
        erro.textContent = 'O modo visual só abre quando o XML está bem formado. Corrija no código: ' + problema;
        erro.hidden = false;
        novo = 'codigo';
      }
    }
    modo = novo;
    visual.hidden = modo !== 'visual';
    codigo.hidden = modo !== 'codigo';
    document.querySelectorAll('[data-modo]').forEach(b => { b.classList.toggle('active', b.dataset.modo === modo); b.setAttribute('aria-pressed', b.dataset.modo === modo); });
    if (modo === 'codigo') editor?.refresh();
  };
  document.querySelectorAll('[data-modo]').forEach(b => b.addEventListener('click', () => b.dataset.modo !== modo && mostrar(b.dataset.modo)));

  const linha = @json($errors->first('xml')).match(/linha (\d+)/);
  mostrar(linha ? 'codigo' : 'visual');
  if (editor && linha) {
    const n = Math.min(Math.max(linha[1] - 1, 0), editor.lineCount() - 1);
    editor.addLineClass(n, 'background', 'linha-erro');
    editor.setCursor(n);
    editor.scrollIntoView({line: n, ch: 0}, 150);
  }
  document.getElementById('do-arquivo').addEventListener('change', async e => {
    const t = await e.target.files[0]?.text();
    e.target.value = '';
    if (!t) return;
    gravar(t);
    alterado = true;
    if (modo === 'visual') { modo = 'codigo'; mostrar('visual'); }
  });
  editor ? editor.on('change', () => { alterado = true; }) : area.addEventListener('input', () => { alterado = true; });
  document.getElementById('form-xml').addEventListener('submit', () => { sincronizar(); alterado = false; });
  addEventListener('beforeunload', e => { if (alterado) e.preventDefault(); });
})();
</script>
@endsection
