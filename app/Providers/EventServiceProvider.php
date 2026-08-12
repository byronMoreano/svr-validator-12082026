<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Mapeo explícito de eventos y listeners de la aplicación.
     *
     * El flujo de validación IA se gestiona mediante los controladores
     * y Jobs especializados de la aplicación.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        //
    ];

    /**
     * Bootstrap de los eventos de la aplicación.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Indica si Laravel debe descubrir automáticamente eventos
     * y listeners dentro de la aplicación.
     *
     * Se mantiene en false para evitar que listeners legacy
     * puedan registrarse automáticamente.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}