<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    protected function respostaXml(string $xml, string $nome): Response
    {
        return response($xml)->withHeaders([
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => (request()->boolean('baixar') ? 'attachment' : 'inline').'; filename="'.$nome.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** A regra "mimes" do Laravel olha o conteúdo e recusa XML/TXT legítimos; aqui vale a extensão. */
    protected function conferirExtensao(UploadedFile $arquivo, array $permitidas, string $campo): void
    {
        if (! in_array(strtolower($arquivo->getClientOriginalExtension()), $permitidas)) {
            throw ValidationException::withMessages([
                $campo => $arquivo->getClientOriginalName().': tipo de arquivo não aceito. Use '.implode(', ', $permitidas).'.',
            ]);
        }
    }
}
