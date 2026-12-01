<div class="mx-auto max-w-3xl px-4 py-16">
    <div class="rounded-2xl border border-emerald-500/20 bg-gray-900/60 p-8 shadow-2xl">
        <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-300 border border-emerald-500/20">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M5 13l4 4L19 7"></path>
            </svg>
        </div>

        <h1 class="text-2xl font-semibold text-white">
            Bienvenido{{ $fullname ? ', '.$fullname : ', '.$username }}
        </h1>

        <p class="mt-3 text-sm text-gray-400">
            Tu cuenta está activa, pero aún no tiene un módulo asignado, por lo que no hay una sección
            a la que podamos redirigirte después de iniciar sesión.
        </p>

        <div class="mt-6 rounded-lg border border-white/5 bg-white/5 p-4 text-sm text-gray-300">
            Si necesitas acceso a algún módulo, solicítalo al administrador del sistema.
            Cuando se te asigne un rol o el permiso de asistencia, esta página dejará de mostrarse.
        </div>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('profile.edit') }}"
               class="rounded-lg bg-emerald-500/15 px-4 py-2 text-xs font-bold uppercase tracking-widest text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/25">
                Mi perfil
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg px-4 py-2 text-xs font-bold uppercase tracking-widest text-gray-400 border border-white/10 hover:text-white">
                    Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</div>
