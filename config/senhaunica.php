<?php

// Só o que difere do padrão da biblioteca uspdev/senhaunica-socialite.
// Quem pode entrar: SENHAUNICA_ADMINS no .env + números liberados na tela Acessos.
// onlyLocalUsers fica desligado porque a biblioteca não conhece a tabela acessos;
// o controle é do middleware App\Http\Middleware\SomenteAdmins.
return [
    'template' => 'layouts.app',
    'debug' => (bool) env('SENHAUNICA_DEBUG', false),
];
