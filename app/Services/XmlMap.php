<?php

namespace App\Services;

use App\Models\Edicao;
use App\Models\Registro;
use DOMDocument;
use DOMElement;

/**
 * Leitura e escrita dos XML do M.A.P.
 *
 * Três formatos são aceitos:
 *  - <registros> com vários <metadata generation="MAP"> (o catálogo inteiro, MAP.xml)
 *  - <document> com <head> (metadados MAP + eDictor) e <body> (hiperedição), um por documento (0031.xml)
 *  - um <metadata> avulso
 */
class XmlMap
{
    /** Abre um XML bem formado ou lança XmlInvalido com a linha do erro. */
    public static function abrir(string $xml): DOMDocument
    {
        $xml = preg_replace('/^\xEF\xBB\xBF/', '', trim($xml));
        if ($xml === '') {
            throw new XmlInvalido('O arquivo está vazio.');
        }
        if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw new XmlInvalido('XML com DOCTYPE ou ENTITY não é aceito.');
        }
        $anterior = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $dom = new DOMDocument;
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE);
        $erro = libxml_get_errors()[0] ?? null;
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        if (! $ok) {
            throw new XmlInvalido('XML mal formado na linha '.($erro->line ?? '?').': '.trim($erro->message ?? 'erro desconhecido'));
        }

        return $dom;
    }

    /**
     * @return array{registros: array<int, array{codigo: ?string, campos: array, extras: array}>, edicao: ?string, titulo: ?string, avisos: array}
     */
    public function analisar(string $xml): array
    {
        $avisos = [];
        try {
            $dom = self::abrir($xml);
        } catch (XmlInvalido $e) {
            // O catálogo completo é lido ficha a ficha: um erro de sintaxe em uma não derruba as outras.
            if (! preg_match('/<registros\b/', $xml)) {
                throw $e;
            }

            return $this->analisarEmPartes($xml, $e->getMessage());
        }

        $raiz = $dom->documentElement;
        if (! in_array($raiz->nodeName, ['registros', 'document', 'metadata'])) {
            throw new XmlInvalido("Formato não reconhecido: a raiz é <{$raiz->nodeName}>, mas era esperado <registros>, <document> ou <metadata>.");
        }

        $registros = [];
        $blocos = $raiz->nodeName === 'metadata' ? [$raiz] : iterator_to_array($dom->getElementsByTagName('metadata'));
        foreach ($blocos as $bloco) {
            if ($bloco->getAttribute('generation') === 'MAP') {
                $registros[] = $this->lerMetadados($bloco);
            }
        }

        $edicao = $titulo = null;
        if ($raiz->nodeName === 'document' && $dom->getElementsByTagName('w')->length > 0) {
            $titulo = $dom->getElementsByTagName('text')->item(0)?->getAttribute('title') ?: null;
            $edicao = $this->semMetadadosMap($dom);
        }
        if (! $registros && ! $edicao) {
            throw new XmlInvalido('Nenhum metadado M.A.P. nem texto editado foi encontrado no XML.');
        }

        return compact('registros', 'edicao', 'titulo', 'avisos');
    }

    private function analisarEmPartes(string $xml, string $erro): array
    {
        $avisos = [$erro.' As fichas foram lidas uma a uma.'];
        $registros = [];
        preg_match_all('/<metadata\b.*?<\/metadata>/s', $xml, $m);
        foreach ($m[0] as $i => $bloco) {
            $anterior = libxml_use_internal_errors(true);
            $dom = new DOMDocument;
            $bloco = str_ireplace(['<!DOCTYPE', '<!ENTITY'], '', $bloco);
            $dom->loadXML($bloco, LIBXML_NONET | LIBXML_RECOVER);
            $recuperado = libxml_get_errors() !== [];
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);

            $esperados = substr_count($bloco, '<meta>');
            if ($recuperado && $dom->getElementsByTagName('meta')->length < $esperados || ! $dom->documentElement) {
                // etiqueta estranha dentro de <v>: lê os pares pelo texto
                $dom = $this->lerPares($bloco);
            }
            $registro = $this->lerMetadados($dom->documentElement);
            if ($recuperado) {
                $avisos[] = 'A ficha '.($registro['codigo'] ?? 'nº '.($i + 1)).' tinha erro de sintaxe e foi recuperada; confira o conteúdo.';
            }
            $registros[] = $registro;
        }

        return ['registros' => $registros, 'edicao' => null, 'titulo' => null, 'avisos' => $avisos];
    }

    private function lerPares(string $bloco): DOMDocument
    {
        $dom = new DOMDocument;
        $raiz = $dom->appendChild($dom->createElement('metadata'));
        preg_match_all('/<n>(.*?)<\/n>\s*<v>(.*?)(?:<\/v>|<\/meta>)/s', $bloco, $pares, PREG_SET_ORDER);
        foreach ($pares as [, $n, $v]) {
            $meta = $raiz->appendChild($dom->createElement('meta'));
            foreach (['n' => $n, 'v' => $v] as $tag => $valor) {
                $meta->appendChild($dom->createElement($tag))
                    ->appendChild($dom->createTextNode(html_entity_decode(strip_tags($valor), ENT_QUOTES | ENT_XML1)));
            }
        }

        return $dom;
    }

    private function lerMetadados(DOMElement $bloco): array
    {
        $mapa = self::chavesPorNome();
        $vistos = $campos = $extras = [];
        $codigo = null;

        foreach ($bloco->getElementsByTagName('meta') as $meta) {
            $n = trim($meta->getElementsByTagName('n')->item(0)?->textContent ?? '');
            $no = $meta->getElementsByTagName('v')->item(0);
            foreach ($no ? iterator_to_array($no->getElementsByTagName('br')) : [] as $br) {
                $br->parentNode->replaceChild($br->ownerDocument->createTextNode("\n"), $br);
            }
            $v = self::limparValor($no?->textContent ?? '');
            if ($n === '') {
                continue;
            }
            if ($n === 'codigo_MAP') {
                $codigo = trim($v, "[] \t\n") ?: null;

                continue;
            }
            $chave = $mapa[$n][$vistos[$n] ?? 0] ?? null;
            $vistos[$n] = ($vistos[$n] ?? 0) + 1;
            if ($chave) {
                $campos[$chave] = $v;
            } elseif ($v !== '' && $v !== '-') {
                // ocorrência a mais de um campo conhecido completa a primeira se ela veio vazia
                $primeira = $mapa[$n][0] ?? null;
                if ($primeira && in_array($campos[$primeira] ?? '', ['', '-'])) {
                    $campos[$primeira] = $v;
                } else {
                    $extras[] = ['n' => $n, 'v' => $v];
                }
            }
        }

        return compact('codigo', 'campos', 'extras');
    }

    /** Remove sobras do sistema antigo: "OP1", "OP2"… eram ids de <option> gravados junto com o valor. */
    private static function limparValor(string $v): string
    {
        $v = trim(preg_replace('/[ \t]+/', ' ', str_replace("\u{00A0}", ' ', $v)));

        return preg_replace('/^OP\d+/', '', $v);
    }

    /** nome do <n> => chaves de config/map.php na ordem em que aparecem no XML */
    public static function chavesPorNome(): array
    {
        $mapa = [];
        foreach (config('map.campos') as $chave => $campo) {
            $mapa[$campo['n'] ?? $chave][] = $chave;
        }

        return $mapa;
    }

    /** O que public/js/xml-visual.js precisa saber do padrão: campos, modelos de blocos, etiquetas e descritores. */
    public static function dadosDoEditor(): array
    {
        $sugestoes = Registro::sugestoes();

        return [
            'campos' => collect(config('map.campos'))->map(fn ($c, $chave) => [
                'chave' => $chave, 'n' => $c['n'] ?? $chave, 'secao' => $c['secao'], 'rotulo' => $c['rotulo'], 'tipo' => $c['tipo'] ?? 'texto',
                'ajuda' => $c['ajuda'] ?? '', 'opcoes' => $sugestoes[$chave] ?? $c['opcoes'] ?? [],
            ])->values(),
            'secoes' => config('map.secoes'),
            'etiquetas' => config('map.etiquetas'),
            'modelos' => config('map.modelos'),
            'descritores' => config('map.descritores'),
        ];
    }

    /** XML da edição sem o bloco MAP, que vive na ficha e é recolocado na exportação. */
    private function semMetadadosMap(DOMDocument $dom): string
    {
        foreach (iterator_to_array($dom->getElementsByTagName('metadata')) as $bloco) {
            if ($bloco->getAttribute('generation') === 'MAP') {
                // leva junto o que a exportação recoloca, para a ida e volta não acumular linhas em branco
                while (($antes = $bloco->previousSibling) && ($antes->nodeType === XML_TEXT_NODE && trim($antes->textContent) === ''
                    || $antes->nodeType === XML_COMMENT_NODE && trim($antes->textContent) === 'MAP metadata')) {
                    $antes->parentNode->removeChild($antes);
                }
                if ($bloco->parentNode instanceof DOMElement) {
                    $bloco->parentNode->removeAttribute('id');
                }
                $bloco->parentNode->removeChild($bloco);
            }
        }

        return $dom->saveXML($dom->documentElement);
    }

    // ------------------------------------------------------------------ Escrita

    /**
     * XML completo de um documento: metadados da ficha + hiperedição.
     * $internos inclui os campos de controle interno (config/map.php), que o público não vê.
     */
    public function exportar(Registro $registro, ?Edicao $edicao = null, bool $internos = true): string
    {
        $bloco = $this->blocoMetadados($registro, $internos);
        $inicio = "<?xml version='1.0' encoding='utf-8'?>\n";
        if (! $edicao) {
            return $inicio."<document>\n<head id=\"".self::escapar($registro->codigo)."\">\n<!--MAP metadata-->\n$bloco</head>\n</document>\n";
        }

        $dom = self::abrir($edicao->xml);
        $raiz = $dom->documentElement;
        $head = $dom->getElementsByTagName('head')->item(0)
            ?? $raiz->insertBefore($dom->createElement('head'), $raiz->firstChild);
        $head->setAttribute('id', $registro->codigo);
        $fragmento = $dom->createDocumentFragment();
        $fragmento->appendXML("\n<!--MAP metadata-->\n".rtrim($bloco));
        foreach (iterator_to_array($head->childNodes) as $no) { // evita acumular o comentário a cada ida e volta
            if ($no->nodeType === XML_COMMENT_NODE && trim($no->textContent) === 'MAP metadata') {
                $head->removeChild($no);
            }
        }
        $head->insertBefore($fragmento, $head->firstChild);

        return $inicio.$dom->saveXML($raiz)."\n";
    }

    /** O catálogo inteiro no formato <registros> (MAP.xml). */
    public function exportarTodos(iterable $registros, bool $internos = true): string
    {
        $xml = "<?xml version='1.0' encoding='utf-8'?>\n<registros>\n";
        foreach ($registros as $registro) {
            $xml .= $this->blocoMetadados($registro, $internos);
        }

        return $xml."</registros>\n";
    }

    private function blocoMetadados(Registro $registro, bool $internos): string
    {
        $pares = [['codigo_MAP', $registro->codigo]];
        foreach (config('map.campos') as $chave => $campo) {
            if (! $internos && ! empty($campo['interno'])) {
                continue;
            }
            $valor = trim((string) ($registro->metadados[$chave] ?? ''));
            if ($valor === '' && ! empty($campo['opcional'])) {
                continue;
            }
            // o manual pede traço nos campos não preenchidos
            $pares[] = [$campo['n'] ?? $chave, $valor === '' ? '-' : $valor];
        }
        foreach ($internos ? $registro->extras ?? [] : [] as $extra) {
            $pares[] = [$extra['n'], $extra['v']];
        }

        $xml = "  <metadata generation=\"MAP\">\n";
        foreach ($pares as [$n, $v]) {
            $xml .= "    <meta>\n      <n>".self::escapar($n)."</n>\n      <v>".self::escapar($v)."</v>\n    </meta>\n";
        }

        return $xml."  </metadata>\n";
    }

    private static function escapar(string $texto): string
    {
        $texto = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $texto);

        return htmlspecialchars($texto, ENT_XML1 | ENT_COMPAT);
    }
}
