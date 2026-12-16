<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class HtmlSeguro
{
    public function limpar(string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['http', 'https'])
            ->dropElement('form')
            ->allowAttribute('class', '*')
            ->allowAttribute('id', '*')
            ->allowAttribute('target', 'a')
            ->forceAttribute('a', 'rel', 'noopener')
            ->withMaxInputLength(2_000_000);

        return trim((new HtmlSanitizer($config))->sanitize($html));
    }
}
