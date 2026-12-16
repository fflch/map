<?php

// Só o que difere do padrão da biblioteca uspdev/senhaunica-socialite.
// onlyLocalUsers fica no padrão (false): qualquer pessoa com senha única pode entrar e editar.
return [
    'template' => 'layouts.app',
    'debug' => (bool) env('SENHAUNICA_DEBUG', false),
];
