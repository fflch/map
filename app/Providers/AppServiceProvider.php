<?php

namespace App\Providers;

use App\Models\Pagina;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Atrás do proxy a aplicação recebe http e, às vezes, outro nome de host.
        // Em produção o endereço público é sempre o de APP_URL (inclusive com subpasta).
        if ($this->app->isProduction()) {
            URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
            Paginator::currentPathResolver(fn () => url(request()->path()));
            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
                // vale para cookies seguros e paginação mesmo se o proxy não enviar X-Forwarded-Proto
                request()->server->set('HTTPS', 'on');
            }
        }

        View::composer(['layouts.app', 'portal.inicio'], fn ($view) => $view->with(
            'menuPaginas',
            Pagina::where('no_menu', true)->orderBy('ordem')->get(['id', 'slug', 'titulo']),
        ));
    }
}
