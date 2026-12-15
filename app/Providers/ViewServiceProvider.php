<?php

namespace App\Providers;

use App\View\Composers\ProfileComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Using class based composers...
        View::composer('profile', ProfileComposer::class);

        // Using closure based composers...
        View::composer('*', function ($view) {
            // Menu dinâmico "Administrador do computador": só aparece se o recurso estiver habilitado
            $modo = (int) config('web-ldap-admin.solicitaContaAdmin');
            if ($modo !== 0) {
                \UspTheme::addMenu('solicitaContaAdmin', [
                    'text' => 'Administrador do computador',
                    'can' => 'user',
                    'submenu' => [
                        [
                            'text' => 'Solicitar acesso',
                            'url' => 'solicita',
                            'can' => $modo === 2 ? 'servidor' : 'user',
                        ],
                        [
                            'text' => 'Minhas solicitações',
                            'url' => 'solicitas/minhas',
                            'can' => 'user',
                        ],
                        [
                            'text' => 'Todas as solicitações',
                            'url' => 'solicitas',
                            'can' => 'admin',
                        ],
                    ],
                ]);
            }

            // menu dinâmico badge indicando syncronização de login ativa
            if (config('web-ldap-admin.sincLdapLogin') == 1) {
                $text = '<span class="badge badge-info">on <i class="fas fa-handshake"></i></span>';
                $title = 'Sincronização automática ativada';
            } else {
                $text = '<span class="badge badge-dark"> off <i class="fas fa-handshake-alt-slash"></i></span>';
                $title = 'Sincronização automática desativada';
            }
            \UspTheme::addMenu('web-ldap-admin', [
                'text' => $text,
                'title' => $title,
                'can' => 'manager',
            ]);
        });
    }
}
