<?php

namespace App\Services;

use App\Models\Edicao;
use App\Models\Registro;
use Illuminate\Support\Facades\DB;

/** Aplica um XML ao banco: cria ou atualiza fichas e edições, e devolve um relatório do que fez. */
class Importador
{
    public function __construct(private XmlMap $xml) {}

    /**
     * @param  array{substituir?: bool, publicado?: bool, registro?: ?Registro, edicao?: ?Edicao, motivo?: string}  $opcoes
     *                                                                                                                       substituir: campos vazios no XML apagam os da ficha
     *                                                                                                                       registro/edicao: destino escolhido pela pessoa
     * @return array{criados: array, atualizados: array, iguais: int, edicoes: array, avisos: array}
     */
    public function importar(string $conteudo, string $arquivo, array $opcoes = []): array
    {
        $dados = $this->xml->analisar($conteudo);
        $relatorio = ['criados' => [], 'atualizados' => [], 'iguais' => 0, 'edicoes' => [], 'avisos' => $dados['avisos']];
        $motivo = $opcoes['motivo'] ?? "Antes de importar $arquivo";
        $destino = $opcoes['registro'] ?? $opcoes['edicao']?->registro ?? null;

        DB::transaction(function () use ($dados, $opcoes, $arquivo, $motivo, $destino, &$relatorio) {
            $ultimo = null;
            foreach ($dados['registros'] as $item) {
                $codigo = count($dados['registros']) === 1 && $destino ? $destino->codigo : $item['codigo'];
                if (! $codigo || ! preg_match('/^\w{1,20}$/', $codigo)) {
                    $relatorio['avisos'][] = 'Ficha sem código M.A.P. válido: '.($item['campos']['nome_modernizado'] ?? 'sem nome').'. Ignorada.';

                    continue;
                }
                $registro = Registro::withTrashed()->firstWhere('codigo', $codigo)
                    ?? new Registro(['codigo' => $codigo, 'metadados' => [], 'publicado' => $opcoes['publicado'] ?? false]);
                if ($registro->trashed()) {
                    $relatorio['avisos'][] = "A ficha $codigo está na lixeira e não foi alterada. Restaure-a antes de importar.";

                    continue;
                }
                $novo = ! $registro->exists;
                $this->aplicar($registro, $item, $opcoes['substituir'] ?? false);
                $registro->motivo = $motivo;
                if ($novo || $registro->isDirty(['metadados', 'extras'])) {
                    $registro->save();
                    $relatorio[$novo ? 'criados' : 'atualizados'][] = $codigo;
                } else {
                    $relatorio['iguais']++;
                }
                $ultimo = $registro;
            }

            if ($dados['edicao']) {
                $registro = $destino ?? $ultimo ?? $this->pelaNomenclatura($arquivo);
                if (! $registro) {
                    throw new XmlInvalido('O XML tem o texto editado, mas não diz a qual ficha pertence. Escolha a ficha no formulário de importação.');
                }
                $relatorio['edicoes'][] = $this->gravarEdicao($registro, $dados, $arquivo, $motivo, $opcoes['edicao'] ?? null);
            }
        });

        return $relatorio;
    }

    public function aplicar(Registro $registro, array $item, bool $substituir): void
    {
        $metadados = $registro->metadados ?? [];
        foreach ($item['campos'] as $chave => $valor) {
            if ($substituir || ! in_array($valor, ['', '-'])) {
                $metadados[$chave] = $valor === '-' ? '' : $valor;
            }
        }
        // ordem fixa das chaves: sem isso, gravar os mesmos valores pareceria uma alteração
        $registro->metadados = array_filter(
            array_merge(array_intersect_key(array_fill_keys(array_keys(config('map.campos')), ''), $metadados), $metadados),
            fn ($v) => $v !== '' && $v !== null,
        );
        if ($substituir || $item['extras']) {
            $registro->extras = $item['extras'] ?: null;
        }
    }

    private function pelaNomenclatura(string $arquivo): ?Registro
    {
        return preg_match('/^(\d{4})(?!\d)/', basename($arquivo), $m) ? Registro::firstWhere('codigo', $m[1]) : null;
    }

    private function gravarEdicao(Registro $registro, array $dados, string $arquivo, string $motivo, ?Edicao $edicao): array
    {
        (new Hiperedicao($dados['edicao']))->validar();
        $titulo = $dados['titulo'] ?: pathinfo($arquivo, PATHINFO_FILENAME);
        $doMesmoDocumento = $dados['registros'] !== []; // traz os metadados da própria ficha
        $edicao ??= $registro->edicoes()->where('titulo', $titulo)->first()
            ?? ($doMesmoDocumento && $registro->edicoes()->count() === 1 ? $registro->edicoes()->first() : null)
            ?? new Edicao(['registro_id' => $registro->id, 'titulo' => $titulo, 'ordem' => $registro->edicoes()->count() + 1]);
        $nova = ! $edicao->exists;
        $edicao->xml = $dados['edicao'];
        $edicao->motivo = $motivo;
        $edicao->save();

        return ['id' => $edicao->id, 'titulo' => $edicao->titulo, 'codigo' => $registro->codigo, 'nova' => $nova, 'alterada' => $nova || $edicao->wasChanged('xml')];
    }
}
