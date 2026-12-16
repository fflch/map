<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Hiperedição em camadas do eDictor.
 *
 * Estrutura: text > sc (seção) > p (parágrafo) > s (sentença) > w (palavra).
 * Cada palavra tem <o> (original), zero ou mais <e t="..."> (edições) e <m v="..."> (morfologia).
 * <bk t="l|p|c"> dentro de <o> marca quebra de linha, página ou coluna, e pode conter
 * cabeçalho/rodapé da página (<sce>). O atributo t de sc/p/s/w é o descritor paleográfico.
 */
class Hiperedicao
{
    private ?DOMDocument $dom = null;

    private array $prioridade;

    // estado da renderização
    private array $paginas;

    private array $abertas;

    private string $html;

    public function __construct(private string $xml)
    {
        $this->prioridade = array_flip(array_keys(config('map.etiquetas')));
    }

    private function dom(): DOMDocument
    {
        if (! $this->dom) {
            $this->dom = XmlMap::abrir($this->xml);
            if ($this->atualizacaoAcimaDaModernizacao()) {
                [$this->prioridade['atu'], $this->prioridade['mod']] = [$this->prioridade['mod'], $this->prioridade['atu']];
            }
        }

        return $this->dom;
    }

    private function xpath(string $consulta, ?DOMNode $no = null): \DOMNodeList
    {
        return (new DOMXPath($this->dom()))->query($consulta, $no);
    }

    /** Algumas edições (ex.: 0031) foram feitas com a hierarquia invertida; a ordem no XML denuncia. */
    private function atualizacaoAcimaDaModernizacao(): bool
    {
        $x = new DOMXPath($this->dom);
        $acima = $x->evaluate('count(//w[e[@t="atu"]/following-sibling::e[@t="mod"]])');

        return $acima > $x->evaluate('count(//w[e[@t="mod"]/following-sibling::e[@t="atu"]])');
    }

    public function xml(): string
    {
        return $this->dom()->saveXML($this->dom()->documentElement);
    }

    public function contarPalavras(): int
    {
        return $this->xpath('//w[normalize-space(o) != ""]')->length;
    }

    public function contarPaginas(): int
    {
        return $this->xpath('//bk[@t="p"]')->length + 1;
    }

    public function camadasDisponiveis(): array
    {
        $usadas = [];
        foreach ($this->xpath('//w/e/@t') as $t) {
            $usadas[$t->value] = true;
        }

        return array_keys(array_filter(config('map.camadas'),
            fn ($c) => ! $c['requer'] || array_intersect($c['requer'], array_keys($usadas))));
    }

    /** Descritores paleográficos já usados nesta edição. */
    public function descritores(): array
    {
        return array_values(array_unique(array_map(fn ($t) => $t->value, iterator_to_array($this->xpath('//text//@t[parent::w or parent::s or parent::p]')))));
    }

    public function temMorfologia(): bool
    {
        return $this->xpath('//w/m/@v')->length > 0;
    }

    // ------------------------------------------------------------------ Leitura

    /** Etiqueta que vale para a palavra na camada: a mais alta na hierarquia entre as permitidas. */
    private function edicaoDaPalavra(DOMElement $w, string $camada): ?DOMElement
    {
        $regra = config("map.camadas.$camada");
        $melhor = null;
        $maior = -2;
        foreach ($w->childNodes as $e) {
            if ($e->nodeName !== 'e') {
                continue;
            }
            $t = $e->getAttribute('t');
            if (isset($regra['somente']) ? ! in_array($t, $regra['somente']) : in_array($t, $regra['sem'])) {
                continue;
            }
            $p = $this->prioridade[$t] ?? -1; // etiqueta personalizada fica abaixo das conhecidas
            if ($p > $maior) {
                [$maior, $melhor] = [$p, $e];
            }
        }

        return $melhor;
    }

    private static function filho(DOMElement $w, string $nome): ?DOMElement
    {
        foreach ($w->childNodes as $f) {
            if ($f->nodeName === $nome) {
                return $f;
            }
        }

        return null;
    }

    /** Texto próprio de <o>, sem o dos cabeçalhos aninhados nas quebras. */
    private static function textoOriginal(DOMElement $w): string
    {
        $texto = '';
        foreach (self::filho($w, 'o')?->childNodes ?? [] as $no) {
            $texto .= $no->nodeType === XML_TEXT_NODE ? $no->textContent : '';
        }

        return $texto;
    }

    /** HTML de cada página na camada pedida: [1 => html, 2 => html, ...] */
    public function paginas(string $camada): array
    {
        $this->paginas = $this->abertas = [];
        $this->html = '';
        foreach ($this->xpath('//body/text') as $texto) {
            $this->percorrer($texto, $camada);
        }
        $this->paginas[] = $this->html;

        return array_combine(range(1, count($this->paginas)), $this->paginas);
    }

    private function percorrer(DOMNode $no, string $camada): void
    {
        foreach ($no->childNodes as $f) {
            if (! $f instanceof DOMElement) {
                continue;
            }
            match ($f->nodeName) {
                'sc' => $this->bloco('section', 'sc', $f, $camada),
                'sce' => $this->bloco('div', 'sce', $f, $camada),
                'p' => $this->bloco('p', 'par', $f, $camada),
                's' => $this->bloco('span', 'sen', $f, $camada),
                'w' => $this->palavraHtml($f, $camada),
                default => $this->percorrer($f, $camada),
            };
        }
    }

    private function bloco(string $tag, string $classe, DOMElement $el, string $camada): void
    {
        $abre = "<$tag class=\"$classe".self::classeDescritor($el).'"'.self::atributoDescritor($el).'>';
        $this->html .= $abre;
        $this->abertas[] = [$tag, $abre];
        $this->percorrer($el, $camada);
        array_pop($this->abertas);
        $this->html .= "</$tag>";
    }

    private static function classeDescritor(DOMElement $el): string
    {
        $t = $el->getAttribute('t');

        return $t === '' ? '' : ' desc d-'.Str::slug(str_replace('_', '-', $t));
    }

    private static function atributoDescritor(DOMElement $el): string
    {
        $t = $el->getAttribute('t');

        return $t === '' ? '' : ' data-d="'.e(str_replace('_', ' ', $t)).'"';
    }

    private function palavraHtml(DOMElement $w, string $camada): void
    {
        $original = self::textoOriginal($w);
        $edicoes = [];
        foreach ($w->childNodes as $e) {
            if ($e->nodeName === 'e') {
                $edicoes[] = [$e->getAttribute('t'), $e->textContent];
            }
        }
        $comentario = self::filho($w, 'comment');
        $abre = '<span class="w'.($edicoes ? ' ed' : '').($comentario ? ' com' : '').self::classeDescritor($w).'" data-w="'.e($w->getAttribute('id')).'"'.self::atributoDescritor($w);
        if ($edicoes) {
            $abre .= ' data-o="'.e($original).'" data-e="'.e(json_encode($edicoes, JSON_UNESCAPED_UNICODE)).'"';
        }
        if ($comentario) {
            $abre .= ' data-c="'.e(trim($comentario->getAttribute('title').': '.$comentario->textContent, ': ')).'"';
        }
        $abre .= '>';

        $edicao = $this->edicaoDaPalavra($w, $camada);
        $quebras = [];
        $this->html .= $abre;
        if ($edicao) {
            $this->html .= $edicao->getAttribute('t') === 'del' ? '' : e($edicao->textContent);
        }
        foreach (self::filho($w, 'o')?->childNodes ?? [] as $no) {
            if ($no->nodeType === XML_TEXT_NODE) {
                $this->html .= $edicao ? '' : e($no->textContent);
            } elseif ($no->nodeName === 'bk') {
                // na forma editada a palavra sai inteira e as quebras vêm depois dela
                $edicao ? $quebras[] = $no : $this->quebra($no, $camada, $abre);
            }
        }
        $this->html .= '</span>';
        foreach ($quebras as $bk) {
            $this->quebra($bk, $camada);
        }
        $this->html .= ' ';
    }

    private function quebra(DOMElement $bk, string $camada, ?string $palavraAberta = null): void
    {
        if ($bk->getAttribute('t') !== 'p') {
            $this->html .= $bk->getAttribute('t') === 'c' ? '<br class="coluna">' : '<br>';

            return;
        }

        $cabecalhos = $rodapes = [];
        foreach ($bk->childNodes as $f) {
            if ($f->nodeName === 'sce') {
                $f->getAttribute('t') === 'footer' ? $rodapes[] = $f : $cabecalhos[] = $f;
            }
        }
        $this->html .= $palavraAberta ? '</span>' : '';
        foreach (array_reverse($this->abertas) as [$tag]) {
            $this->html .= "</$tag>";
        }
        $abertas = $this->abertas;
        $this->abertas = [];
        foreach ($rodapes as $f) {
            $this->bloco('div', 'sce', $f, $camada);
        }
        $this->paginas[] = $this->html;
        $this->html = '';
        foreach ($cabecalhos as $f) {
            $this->bloco('div', 'sce', $f, $camada);
        }
        $this->abertas = $abertas;
        foreach ($abertas as [, $abre]) {
            $this->html .= $abre;
        }
        $this->html .= $palavraAberta ?? '';
    }

    /** Texto simples da camada, com quebras de linha e separador de página, ou corrido (para a busca). */
    public function texto(string $camada, bool $quebras = true): string
    {
        $paginas = [];
        foreach ($this->paginas($camada) as $html) {
            $html = str_replace(['<br>', '<br class="coluna">'], $quebras ? "\n" : '', $html);
            $html = preg_replace('/<\/(p|div|section)>/', $quebras ? "\n\n" : ' ', $html);
            $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
            $texto = preg_replace('/[ \t]+/', ' ', $texto);
            $paginas[] = trim(preg_replace(['/ *\n */', '/\n{3,}/'], ["\n", "\n\n"], $texto));
        }

        return implode($quebras ? "\n\n".str_repeat('_', 50)."\n\n" : ' ', $paginas);
    }

    /** Texto com anotação morfossintática: palavra/ETIQUETA, uma sentença por parágrafo. */
    public function anotado(): string
    {
        $linhas = [];
        foreach ($this->xpath('//s') as $s) {
            $palavras = [];
            foreach ($this->xpath('.//w[m/@v]', $s) as $w) {
                $forma = $this->edicaoDaPalavra($w, 'atualizada')?->textContent ?? self::textoOriginal($w);
                $marcas = $this->xpath('m[@v]', $w);
                foreach ($marcas as $m) {
                    $parte = trim($m->textContent) !== '' && $marcas->length > 1 ? $m->textContent : $forma;
                    $palavras[] = str_replace(' ', '_', trim($parte)).'/'.$m->getAttribute('v');
                }
            }
            if ($palavras) {
                $linhas[] = implode(' ', $palavras);
            }
        }

        return implode("\n\n", $linhas)."\n";
    }

    // ------------------------------------------------------------------ Edição palavra a palavra

    private function localizar(string $id): DOMElement
    {
        if (! preg_match('/^[\w.-]+$/', $id) || ! ($w = $this->xpath("//w[@id='$id']")->item(0))) {
            throw new XmlInvalido("Palavra $id não encontrada nesta edição.");
        }

        return $w;
    }

    private function assinatura(DOMElement $w): string
    {
        return md5($w->C14N());
    }

    /** Dados da palavra para o formulário. As quebras dentro de <o> viram {1}, {2}... */
    public function palavra(string $id): array
    {
        $w = $this->localizar($id);
        $original = '';
        $n = 0;
        foreach (self::filho($w, 'o')?->childNodes ?? [] as $no) {
            $original .= $no instanceof DOMElement ? '{'.(++$n).'}' : $no->textContent;
        }
        $edicoes = $morfologia = [];
        foreach ($w->childNodes as $f) {
            if ($f->nodeName === 'e') {
                $edicoes[] = ['t' => $f->getAttribute('t'), 'v' => $f->textContent];
            } elseif ($f->nodeName === 'm' && $f->hasAttribute('v')) {
                $morfologia[] = ['v' => $f->getAttribute('v'), 'texto' => $f->textContent];
            }
        }

        return [
            'id' => $id,
            'original' => $original,
            'descritor' => $w->getAttribute('t'),
            'edicoes' => $edicoes,
            'morfologia' => $morfologia,
            'quebras' => $n,
            'assinatura' => $this->assinatura($w),
        ];
    }

    /** Aplica o formulário; a assinatura impede sobrescrever a alteração simultânea de outra pessoa. */
    public function atualizarPalavra(string $id, array $dados): void
    {
        $w = $this->localizar($id);
        if ($dados['assinatura'] !== $this->assinatura($w)) {
            throw new XmlInvalido('Esta palavra foi alterada por outra pessoa enquanto você editava. Recarregue a página.');
        }

        $o = self::filho($w, 'o') ?? $w->insertBefore($this->dom()->createElement('o'), $w->firstChild);
        $quebras = array_values(array_filter(iterator_to_array($o->childNodes), fn ($no) => $no instanceof DOMElement));
        $partes = preg_split('/\{(\d+)\}/', $dados['original'] ?? '', -1, PREG_SPLIT_DELIM_CAPTURE);
        $marcas = array_map('intval', array_values(array_filter($partes, fn ($i) => $i % 2 === 1, ARRAY_FILTER_USE_KEY)));
        if ($marcas !== ($quebras ? range(1, count($quebras)) : [])) {
            throw new XmlInvalido('As marcas de quebra {1}, {2}… não podem ser removidas, repetidas nem trocadas de ordem.');
        }
        while ($o->firstChild) {
            $o->removeChild($o->firstChild);
        }
        foreach ($partes as $i => $parte) {
            $o->appendChild($i % 2 ? $quebras[(int) $parte - 1] : $this->dom()->createTextNode($parte));
        }

        ($dados['descritor'] ?? '') !== '' ? $w->setAttribute('t', $dados['descritor']) : $w->removeAttribute('t');

        $this->substituirFilhos($w, 'e', array_map(fn ($e) => ['t', $e['t'], $e['v'] ?? ''], $dados['edicoes'] ?? []));
        if (array_key_exists('morfologia', $dados)) {
            $this->substituirFilhos($w, 'm', array_map(fn ($m) => ['v', $m['v'], $m['texto'] ?? ''], $dados['morfologia'] ?? []));
        }
    }

    private function substituirFilhos(DOMElement $w, string $nome, array $novos): void
    {
        $o = self::filho($w, 'o');
        $posicao = $nome === 'm' ? $this->ultimoFilho($w, 'e') ?? $o : $o;
        foreach (iterator_to_array($w->childNodes) as $f) {
            // <m> sem v é dado auxiliar do eDictor: fica como está
            if ($f->nodeName === $nome && ($nome !== 'm' || $f->hasAttribute('v'))) {
                if ($f->previousSibling?->nodeType === XML_TEXT_NODE && trim($f->previousSibling->textContent) === '') {
                    $w->removeChild($f->previousSibling);
                }
                $w->removeChild($f);
            }
        }
        foreach ($novos as [$atributo, $valor, $texto]) {
            $el = $this->dom()->createElement($nome);
            $el->setAttribute($atributo, $valor);
            if ($texto !== '') {
                $el->appendChild($this->dom()->createTextNode($texto));
            }
            $recuo = $this->dom()->createTextNode("\n              ");
            $w->insertBefore($recuo, $posicao->nextSibling);
            $w->insertBefore($el, $recuo->nextSibling);
            $posicao = $el;
        }
    }

    private function ultimoFilho(DOMElement $w, string $nome): ?DOMElement
    {
        $ultimo = null;
        foreach ($w->childNodes as $f) {
            $ultimo = $f->nodeName === $nome ? $f : $ultimo;
        }

        return $ultimo;
    }

    /** Confere o mínimo de estrutura antes de aceitar um XML editado à mão. */
    public function validar(): void
    {
        if ($this->dom()->documentElement->nodeName !== 'document' || $this->xpath('//body/text')->length === 0) {
            throw new XmlInvalido('A hiperedição precisa ter a estrutura <document><body><text>…</text></body></document>.');
        }
        $ids = [];
        foreach ($this->xpath('//w') as $w) {
            $id = $w->getAttribute('id');
            if ($id === '' || isset($ids[$id])) {
                throw new XmlInvalido($id === '' ? 'Há uma palavra <w> sem id na linha '.$w->getLineNo().'.' : "O id de palavra \"$id\" está repetido (linha ".$w->getLineNo().').');
            }
            $ids[$id] = true;
        }
    }
}
