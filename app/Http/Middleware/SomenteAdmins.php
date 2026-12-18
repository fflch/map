<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só fica logado quem está em SENHAUNICA_ADMINS ou liberado na tela Acessos.
 * Quem não está, foi bloqueado, ou ficou cadastrado de quando qualquer senha única entrava é deslogado
 * e vê a mensagem de pessoa sem acesso.
 */
class SomenteAdmins
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->ehAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login', ['msg' => 'noLocalUser']);
        }

        return $next($request);
    }
}
