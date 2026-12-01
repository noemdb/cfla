<?php

namespace App\Livewire\Admin\Attendance;

use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * PLAN-ASISTENCIA-001 · Fase 1.
 *
 * Portada del módulo. El acceso se comprueba también aquí para que una
 * invocación directa del componente Livewire no pueda evadir el middleware.
 */
class IndexComponent extends Component
{
    public function mount(): void
    {
        Gate::authorize('manage-attendance');
    }

    #[Layout('layouts.dashboard')]
    public function layout(): void
    {
        //
    }

    public function render()
    {
        return view('livewire.admin.attendance.index-component');
    }
}
