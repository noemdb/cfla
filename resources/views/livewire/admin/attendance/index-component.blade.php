<div class="w-full px-4 py-8">
    <div class="mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400/70">Administración</p>
        <h1 class="mt-1 text-2xl font-semibold text-white">Control de asistencia</h1>
        <p class="mt-2 max-w-2xl text-sm text-gray-400">
            Marcaciones biométricas, horarios laborales del personal y formatos de consulta.
            El acceso a este módulo se concede a administradores y a usuarios habilitados
            explícitamente con el permiso de asistencia.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('admon.attendance.import') }}" class="group rounded-xl border border-white/5 bg-gray-900/60 p-5 transition-colors hover:border-emerald-500/30">
            <h2 class="text-sm font-semibold text-white group-hover:text-emerald-300">Carga de marcajes</h2>
            <p class="mt-2 text-sm text-gray-400">
                Previsualización y carga de archivos CSV del reloj biométrico, con control de duplicados.
            </p>
            <p class="mt-4 text-xs font-medium text-emerald-400">Disponible →</p>
        </a>

        <a href="{{ route('admon.attendance.schedules') }}" class="group rounded-xl border border-white/5 bg-gray-900/60 p-5 transition-colors hover:border-violet-500/30">
            <h2 class="text-sm font-semibold text-white group-hover:text-violet-300">Horarios de trabajo</h2>
            <p class="mt-2 text-sm text-gray-400">
                Jerarquía horario, semana, día, turno y hora, asignada a los roles vigentes del personal.
            </p>
            <p class="mt-4 text-xs font-medium text-violet-400">Disponible →</p>
        </a>

        <a href="{{ route('admon.attendance.report') }}" class="group rounded-xl border border-white/5 bg-gray-900/60 p-5 transition-colors hover:border-sky-500/30">
            <h2 class="text-sm font-semibold text-white group-hover:text-sky-300">Formatos y consultas</h2>
            <p class="mt-2 text-sm text-gray-400">
                Consultas por trabajador y por rango de fechas, con filtros operativos y salida PDF.
            </p>
            <p class="mt-4 text-xs font-medium text-sky-400">Disponible →</p>
        </a>

        <a href="{{ route('admon.attendance.personnel') }}" class="group rounded-xl border border-white/5 bg-gray-900/60 p-5 transition-colors hover:border-emerald-500/30">
            <h2 class="text-sm font-semibold text-white group-hover:text-emerald-300">Gestión del personal</h2>
            <p class="mt-2 text-sm text-gray-400">
                Usuarios, perfiles, roles laborales y cargos vinculados al control de asistencia.
            </p>
            <p class="mt-4 text-xs font-medium text-emerald-400">Disponible →</p>
        </a>

        <a href="{{ route('admon.attendance.notes') }}" class="group rounded-xl border border-white/5 bg-gray-900/60 p-5 transition-colors hover:border-amber-500/30">
            <h2 class="text-sm font-semibold text-white group-hover:text-amber-300">Permisos y observaciones</h2>
            <p class="mt-2 text-sm text-gray-400">
                Registros informativos por trabajador y fecha, con auditoría y sin efecto en las marcaciones.
            </p>
            <p class="mt-4 text-xs font-medium text-amber-400">Disponible →</p>
        </a>
    </div>
</div>
