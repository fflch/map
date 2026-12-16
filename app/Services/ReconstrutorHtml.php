<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Remonta o XML do eDictor a partir dos HTML exportados por ele.
 *
 * Usado só na carga inicial, para o documento 0200, cujo XML se perdeu. O HTML da camada
 * atualizada guarda a forma original no atributo title de cada palavra editada; o da
 * semidiplomática fornece a forma expandida, casada pelo número da palavra.
 */
class ReconstrutorHtml
{
    private DOMDocument $saida;

    private array $semi = [];

    private int $id = 0;

    private int $bk = 0;

    private ?DOMElement $ultima = null;

    /** @var array<string, ?DOMElement> */
    private array $no = ['sc' => null, 'p' => null, 's' => null];

    private static function abrir(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET | LIBXML_PARSEHUGE);
        $x = new DOMXPath($dom);
        // rótulos dos descritores, que no HTML vêm misturados ao texto
        foreach (iterator_to_array($x->query('//*[@class="el_type_color" or @class="el_type"]')) as $n) {
            $n->parentNode?->removeChild($n);
        }

        return $x;
    }

    public function montar(string $atualizada, string $semidiplomatica, string $titulo): string
    {
        foreach (self::abrir($semidiplomatica)->query('//a[@name and starts-with(@href, "#")]') as $a) {
            $this->semi[$a->getAttribute('href')] = trim($a->textContent);
        }

        $this->saida = new DOMDocument('1.0', 'utf-8');
        $documento = $this->saida->appendChild($this->saida->createElement('document'));
        $documento->appendChild($this->saida->createElement('head'));
        $texto = $documento->appendChild($this->saida->createElement('body'))->appendChild($this->saida->createElement('text'));
        $texto->setAttribute('id', 'text_1');
        $texto->setAttribute('title', $titulo);

        foreach (self::abrir($atualizada)->query('//td[contains(@class, "page")]') as $i => $pagina) {
            if ($i > 0 && $this->ultima) {
                $this->quebra('p');
            }
            $this->percorrer($pagina, $texto);
        }
        $texto->setAttribute('words', (string) $this->id);

        return $this->saida->saveXML($documento);
    }

    private function elemento(string $tag, DOMNode $pai, ?string $tipo = null): DOMElement
    {
        $el = $pai->appendChild($this->saida->createElement($tag));
        if ($tipo !== null && $tipo !== '') {
            $el->setAttribute('t', $tipo);
        }

        return $el;
    }

    private function percorrer(DOMNode $no, DOMElement $texto, ?string $descritor = null): void
    {
        foreach ($no->childNodes as $f) {
            if ($f->nodeType === XML_TEXT_NODE) {
                foreach (preg_split('/\s+/u', $f->textContent, -1, PREG_SPLIT_NO_EMPTY) as $palavra) {
                    $this->palavra($texto, $palavra, [], $descritor);
                }
            } elseif ($f instanceof DOMElement) {
                $classe = $f->getAttribute('class');
                switch ($f->nodeName) {
                    case 'div':
                        $this->no = ['sc' => $this->elemento('sc', $texto, $classe), 'p' => null, 's' => null];
                        $this->percorrer($f, $texto);
                        break;
                    case 'p':
                        $this->no['p'] = $this->elemento('p', $this->secao($texto), $classe);
                        $this->no['s'] = null;
                        $this->percorrer($f, $texto);
                        break;
                    case 'span':
                        if ($classe !== 'el_type_color' && $f->parentNode->nodeName === 'span') {
                            $this->no['s'] = $this->elemento('s', $this->paragrafo($texto), $classe);
                        }
                        $this->percorrer($f, $texto, $descritor);
                        break;
                    case 'word':
                        $this->percorrer($f, $texto, $classe);
                        break;
                    case 'a':
                        $original = $f->getAttribute('title');
                        $edicoes = [];
                        $semi = $this->semi[$f->getAttribute('href')] ?? null;
                        $atual = trim($f->textContent);
                        if ($semi !== null && $semi !== trim($original)) {
                            $edicoes['exp'] = $semi;
                        }
                        if ($atual !== ($semi ?? trim($original))) {
                            $edicoes['atu'] = $atual;
                        }
                        $this->palavra($texto, trim($original), $edicoes, $descritor);
                        if ($f->getElementsByTagName('br')->length) {
                            $this->quebra('l');
                        }
                        break;
                    case 'br':
                        $this->quebra('l');
                        break;
                    case 'hr': case 'table': case 'script':
                        break;
                    default:
                        $this->percorrer($f, $texto, $descritor);
                }
            }
        }
    }

    private function secao(DOMElement $texto): DOMElement
    {
        return $this->no['sc'] ??= $this->elemento('sc', $texto);
    }

    private function paragrafo(DOMElement $texto): DOMElement
    {
        return $this->no['p'] ??= $this->elemento('p', $this->secao($texto));
    }

    private function palavra(DOMElement $texto, string $original, array $edicoes, ?string $descritor): void
    {
        $s = $this->no['s'] ??= $this->elemento('s', $this->paragrafo($texto));
        $w = $this->elemento('w', $s, $descritor);
        $w->setAttribute('id', (string) ++$this->id);
        $w->appendChild($this->saida->createElement('o'))->appendChild($this->saida->createTextNode($original));
        foreach (array_reverse($edicoes) as $t => $forma) {
            $this->elemento('e', $w, $t)->appendChild($this->saida->createTextNode($forma));
        }
        $this->ultima = $w;
    }

    private function quebra(string $tipo): void
    {
        $o = $this->ultima?->getElementsByTagName('o')->item(0);
        if ($o) {
            $bk = $this->elemento('bk', $o, $tipo);
            $bk->setAttribute('id', 'bk_'.(++$this->bk));
        }
    }
}
