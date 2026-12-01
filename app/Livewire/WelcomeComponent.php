<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Página de destino para usuarios autenticados sin rol ni módulo asignado.
 * No comprueba permisos adicionales: cualquier usuario autenticado puede verla.
 */
class WelcomeComponent extends Component
{
    #[Layout('layouts.dashboard')]
    public function layout(): void
    {
        //
    }

    public function render()
    {
        return view('livewire.welcome', [
            'username' => auth()->user()?->username,
            'fullname' => auth()->user()?->fullname,
        ]);
    }
}
