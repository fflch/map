<?php

// Lido pelo middleware TrustProxies do Laravel. O '*' confia em quem chama diretamente a aplicação
// (o proxy); se a porta do container ficar acessível por fora, informe aqui só o IP do proxy.
return [
    'proxies' => env('TRUSTED_PROXIES', '*'),
];
