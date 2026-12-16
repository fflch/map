<?php

namespace App\Services;

use DOMXPath;

/** Diferenças legíveis entre dois estados de uma ficha, edição ou página. */
class Comparador
{
    private const ROTULOS = [
        'codigo' => 'Código M.A.P.', 'chamada' => 'Frase do mosaico', 'referencia' => 'Referência bibliográfica',
        'publicado' => 'Visível no portal', 'titulo' => 'Título', 'creditos' => 'Créditos', 'ordem' => 'Ordem',
        'publicada' => 'Publicada', 'conteudo' => 'Conteúdo', 'no_menu' => 'No menu', 'extras' => 'Campos extras',
    ];

    /** @return array<int, array{campo: string, antes: string, depois: string}> */
    public function comparar(array $antes, array $depois): array
    {
        $diferencas = [];
        $incluir = function (string $campo, $a, $b) use (&$diferencas) {
            if ((string) $a !== (string) $b) {
                $diferencas[] = ['campo' => $campo, 'antes' => (string) $a, 'depois' => (string) $b];
            }
        };
        foreach ($antes as $coluna => $valor) {
            $novo = $depois[$coluna] ?? null;
            if ($coluna === 'metadados') {
                $a = json_decode($valor ?? '[]', true) ?? [];
                $b = json_decode($novo ?? '[]', true) ?? [];
                foreach (array_keys($a + $b) as $chave) {
                    $incluir(config("map.campos.$chave.rotulo", $chave), $a[$chave] ?? '', $b[$chave] ?? '');
                }
            } elseif ($coluna === 'xml') {
                $this->compararPalavras((string) $valor, (string) $novo, $incluir);
            } elseif ($coluna !== 'nome') { // nome é cópia de nome_modernizado
                $incluir(self::ROTULOS[$coluna] ?? $coluna, $valor, $novo);
            }
        }

        return $diferencas;
    }

    private function compararPalavras(string $antes, string $depois, callable $incluir): void
    {
        if ($antes === $depois) {
            return;
        }
        $a = $this->palavras($antes);
        $b = $this->palavras($depois);
        $iguais = true;
        foreach (array_keys($a + $b) as $id) {
            if (($a[$id] ?? '') !== ($b[$id] ?? '')) {
                $iguais = false;
                $incluir("Palavra $id", $a[$id] ?? '(não existia)', $b[$id] ?? '(retirada)');
            }
        }
        if ($iguais) {
            $incluir('XML', 'estrutura anterior', 'mudança de estrutura ou cabeçalho (nenhuma palavra alterada)');
        }
    }

    private function palavras(string $xml): array
    {
        $x = new DOMXPath(XmlMap::abrir($xml));
        $palavras = [];
        foreach ($x->query('//w') as $w) {
            $partes = [];
            foreach ($w->childNodes as $f) {
                $partes[] = match ($f->nodeName) {
                    'o' => trim($f->textContent),
                    'e' => $f->getAttribute('t').': '.$f->textContent,
                    'm' => $f->getAttribute('v'),
                    default => '',
                };
            }
            $descritor = $w->getAttribute('t');
            $palavras[$w->getAttribute('id')] = implode(' · ', array_filter($partes, fn ($p) => $p !== '')).($descritor ? " [$descritor]" : '');
        }

        return $palavras;
    }
}
