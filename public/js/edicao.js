// Leitura da hiperedição (dicas, descritores) e edição palavra a palavra.
(() => {
  const texto = document.getElementById('texto');
  const el = (tag, props = {}, ...filhos) => { const e = Object.assign(document.createElement(tag), props); e.append(...filhos); return e; };
  const nomeEtiqueta = t => MAP.etiquetas[t] || t;

  // ---------------------------------------------------------------- opções de leitura
  const ligar = (id, classe, inverso) => document.getElementById(id)?.addEventListener('change', e => texto.classList.toggle(classe, e.target.checked !== !!inverso));
  ligar('ver-descritores', 'mostrar-descritores');
  ligar('ver-marcas', 'sem-marcas', true);
  ligar('modo-edicao', 'editando');

  // ---------------------------------------------------------------- dica com original e intervenções
  let dica = null;
  const esconder = () => { dica?.remove(); dica = null; };
  const mostrar = alvo => {
    esconder();
    const w = alvo.closest('.w'), bloco = alvo.closest('[data-d]');
    if (!w && !bloco) return;
    const linhas = [];
    const linha = (rotulo, valor) => linhas.push(el('div', {}, el('b', {textContent: rotulo + ': '}), valor || '(vazio)'));
    if (w?.dataset.e) {
      linha('Original', w.dataset.o);
      JSON.parse(w.dataset.e).forEach(([t, v]) => linha(nomeEtiqueta(t), v));
    }
    if (w?.dataset.c) linha('Comentário', w.dataset.c);
    if (bloco) linha('Descritor', bloco.dataset.d);
    if (!linhas.length) return;
    dica = el('div', {className: 'dica', role: 'tooltip'}, ...linhas);
    document.body.append(dica);
    const r = (w || bloco).getClientRects()[0];
    if (!r) return esconder();
    dica.style.left = Math.max(8, Math.min(r.left + scrollX, document.documentElement.clientWidth - dica.offsetWidth - 8)) + 'px';
    const acima = r.top - dica.offsetHeight - 8;
    dica.style.top = (acima > 120 ? acima : r.bottom + 8) + scrollY + 'px';
  };
  texto.addEventListener('mouseover', e => e.target.closest('.folha') && mostrar(e.target));
  texto.addEventListener('mouseout', esconder);
  texto.addEventListener('click', e => { if (!texto.classList.contains('editando')) mostrar(e.target); });

  // ---------------------------------------------------------------- editor
  const painel = document.getElementById('editor');
  if (!painel) return;
  const canvas = new bootstrap.Offcanvas(painel), form = document.getElementById('form-palavra'), erro = document.getElementById('erro-palavra');
  const campo = id => document.getElementById('p-' + id);
  let atual = null, sujo = false;
  const falhar = m => { erro.textContent = m; erro.hidden = !m; };
  const marcar = () => texto.querySelectorAll('.w').forEach(w => w.classList.toggle('sel', w.dataset.w === atual?.id));

  const requisitar = async (url, opcoes = {}) => {
    const r = await fetch(url, {...opcoes, headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}});
    const corpo = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(r.status === 401 || r.status === 419 ? 'Sua sessão expirou. Entre de novo e recarregue a página.' : corpo.errors ? Object.values(corpo.errors).flat().join(' ') : corpo.message || 'Não foi possível salvar.');
    return corpo;
  };
  const remover = linha => el('button', {type: 'button', className: 'btn btn-outline-danger', title: 'Remover', ariaLabel: 'Remover', innerHTML: '<i class="bi bi-x-lg"></i>', onclick: () => { linha().remove(); sujo = true; }});

  const linhaEdicao = (t = '', v = '') => {
    const tipo = el('select', {className: 'form-select', style: 'max-width: 11rem', ariaLabel: 'Tipo da edição'});
    const opcoes = {...MAP.etiquetas};
    if (t && !opcoes[t]) opcoes[t] = t;
    Object.entries(opcoes).forEach(([k, n]) => tipo.append(el('option', {value: k, textContent: `${n} (${k})`})));
    tipo.value = t || 'mod';
    const linha = el('div', {className: 'input-group mb-2'}, tipo, el('input', {className: 'form-control serifa fs-5', value: v, ariaLabel: 'Forma editada', spellcheck: false}));
    linha.append(remover(() => linha));
    return linha;
  };
  const linhaMorfologia = (v = '', t = '') => {
    const linha = el('div', {className: 'input-group mb-2'}, el('input', {className: 'form-control', value: v, placeholder: 'Etiqueta (ex.: VB-D)', ariaLabel: 'Etiqueta morfológica'}), el('input', {className: 'form-control', value: t, placeholder: 'Parte da palavra', ariaLabel: 'Parte da palavra'}));
    linha.append(remover(() => linha));
    return linha;
  };

  const abrir = async id => {
    if (sujo && !confirm('Descartar o que foi alterado nesta palavra?')) return;
    falhar('');
    try {
      atual = await requisitar(`${MAP.palavras}/${encodeURIComponent(id)}`);
    } catch (e) { return alert(e.message); }
    sujo = false;
    document.getElementById('editor-titulo').textContent = `Palavra ${atual.id}`;
    campo('original').value = atual.original;
    campo('descritor').value = atual.descritor;
    campo('quebras').hidden = !atual.quebras;
    campo('edicoes').replaceChildren(...atual.edicoes.map(e => linhaEdicao(e.t, e.v)));
    campo('morfologia').replaceChildren(...atual.morfologia.map(m => linhaMorfologia(m.v, m.texto)));
    marcar();
    texto.classList.add('com-editor');
    canvas.show();
    texto.querySelector('.w.sel')?.scrollIntoView({block: 'center'});
  };
  const ids = () => [...new Set([...texto.querySelectorAll('.w')].map(w => w.dataset.w))];
  const vizinha = () => { const l = ids(), id = l[l.indexOf(atual?.id) + 1]; if (id) abrir(id); };

  texto.addEventListener('click', e => {
    const w = e.target.closest('.w');
    if (w && texto.classList.contains('editando')) { esconder(); abrir(w.dataset.w); }
  });
  form.addEventListener('input', () => { sujo = true; });
  document.getElementById('nova-edicao').onclick = () => { const l = linhaEdicao(); campo('edicoes').append(l); l.querySelector('input').focus(); sujo = true; };
  document.getElementById('nova-morfologia').onclick = () => { const l = linhaMorfologia(); campo('morfologia').append(l); l.querySelector('input').focus(); sujo = true; };
  document.getElementById('proxima').onclick = vizinha;
  document.getElementById('modo-edicao').addEventListener('change', e => { if (!e.target.checked) canvas.hide(); });
  painel.addEventListener('hidden.bs.offcanvas', () => { atual = null; sujo = false; marcar(); texto.classList.remove('com-editor'); });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    falhar('');
    const botao = form.querySelector('button.btn-map');
    botao.disabled = true;
    try {
      const r = await requisitar(`${MAP.palavras}/${encodeURIComponent(atual.id)}`, {method: 'PATCH', body: JSON.stringify({
        assinatura: atual.assinatura, camada: MAP.camada,
        original: campo('original').value, descritor: campo('descritor').value,
        edicoes: [...campo('edicoes').children].map(l => ({t: l.querySelector('select').value, v: l.querySelector('input').value})),
        morfologia: [...campo('morfologia').children].map(l => { const [a, b] = l.querySelectorAll('input'); return {v: a.value, texto: b.value}; }),
      })});
      Object.entries(r.paginas).forEach(([p, html]) => { const d = texto.querySelector(`[data-pagina="${p}"]`); if (d) d.innerHTML = html; });
      sujo = false;
      await abrir(atual.id); // relê: a assinatura mudou
    } catch (e) { falhar(e.message); }
    botao.disabled = false;
  });
})();
