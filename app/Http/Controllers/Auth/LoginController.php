<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Binnacle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // ✅ Usa 'username' en lugar de 'email'
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required'],
        ]);

        // Solo usuarios activos pueden iniciar sesión
        $credentials['is_active'] = 'enable';

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Bitácora de auditoría (Spec BINNACLE-001, Fase 1).
            Binnacle::logAuthEvent('user_login', [
                'subject' => $user,
                'title' => 'Inicio de sesión',
                'description' => "El usuario {$user->username} inició sesión",
                'severity' => 'info',
            ]);

            // Redirigir según el rol, ignorando "intended" para evitar
            // que usuarios sin privilegios accedan a rutas protegidas.
            if ($user->is_admin || $user->is_diagnostic) {
                return redirect()->to('/admin');
            }

            // Seguimiento de Educación Inicial: mismo orden que
            // MenuBuilder::resolveLayoutForUser() (después de admin), para que
            // el destino coincida con el layout/navbar que verá el usuario.
            // Si además tiene otros flags (profesor, jefatura), esos menús
            // siguen visibles en el dropdown.
            if ($user->isInicialManager()) {
                return redirect()->route('inicials.seguimiento.index');
            }

            if ($user->is_planner) {
                return redirect()->route('app.planning.index');
            }

            if ($user->is_coordinacion) {
                return redirect()->route('app.coordinacion.index');
            }

            if ($user->is_leadership) {
                return redirect()->route('app.leadership.dashboard');
            }

            if ($user->isDirector()) {
                return redirect()->route('app.director.index');
            }

            if ($user->isProfesor()) {
                return redirect()->to('/app/profesors/home');
            }

            // Docente de Educación Inicial. Se comprueba DESPUÉS de isProfesor a
            // propósito: un usuario con ambos roles (profesor + inicial) debe
            // ir al panel del profesor, no al del módulo.
            if ($user->isInicial()) {
                return redirect()->to('/app/inicials');
            }

            if ($user->is_student) {
                return redirect()->to('/app/estudiante/home');
            }

            // PLAN-ASISTENCIA-001: acceso dedicado sin rol administrativo ni
            // laboral. Sin esta rama el usuario caía en la raíz al iniciar sesión.
            if ($user->isAttendance()) {
                return redirect()->route('admon.attendance.index');
            }

            // Sin rol ni módulo asignado: página de destino explícita.
            return redirect()->route('welcome');
        }

        // Bitácora de auditoría (Spec BINNACLE-001, Fase 1): intento fallido.
        Binnacle::logAuthEvent('user_login_failed', [
            'subject_identifier' => $request->input('username'),
            'title' => 'Intento de inicio de sesión fallido',
            'description' => "Intento fallido de inicio de sesión para: {$request->input('username')}",
            'severity' => 'warning',
        ]);

        return back()->withErrors([
            'username' => 'Las credenciales no coinciden.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();

        Auth::logout();

        // Bitácora de auditoría (Spec BINNACLE-001, Fase 1).
        Binnacle::logAuthEvent('user_logout', [
            'subject' => $user,
            'title' => 'Cierre de sesión',
            'description' => $user ? "El usuario {$user->username} cerró sesión" : 'Cierre de sesión',
            'severity' => 'info',
        ]);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
