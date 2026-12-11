@php
    $isEdit = (bool) ($modeEdit && $activity_id);
    $draftKey = 'cfla:activity-draft:'.$pevaluacion_id.':'.($isEdit ? $activity_id : 'new');
@endphp

<div class="fixed inset-0 z-[9998] overflow-y-auto"
     wire:key="activity-modal-{{ $isEdit ? $activity_id : 'create' }}"
     x-data="{
        isFullscreen: false,
        isDirty: false,
        draftKey: @js($draftKey),
        hasDraft: false,
        draftSavedAt: '',
        draftTimer: null,
        fields: ['finicial','ffinal','description','learning','topic','thematic','references','teachingStart','teachingContent','teachingEnd','observations'],
        init() {
            try {
                const raw = localStorage.getItem(this.draftKey);
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (!parsed || !parsed.values) return;
                const differs = this.fields.some((f) => {
                    const draftVal = (parsed.values[f] ?? '').toString().trim();
                    const currVal = ($wire.activityForm[f] ?? '').toString().trim();
                    return draftVal !== '' && draftVal !== currVal;
                });
                if (differs) {
                    this.hasDraft = true;
                    if (parsed.updatedAt) {
                        const d = new Date(parsed.updatedAt);
                        this.draftSavedAt = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    }
                }
            } catch (e) {}
        },
        markDirtyAndScheduleDraft() {
            this.isDirty = true;
            clearTimeout(this.draftTimer);
            this.draftTimer = setTimeout(() => this.persistDraft(), 400);
        },
        persistDraft() {
            try {
                const values = {};
                let hasAny = false;
                for (const f of this.fields) {
                    const val = ($wire.activityForm[f] ?? '').toString();
                    values[f] = val;
                    if (val.trim() !== '') hasAny = true;
                }
                if (hasAny) {
                    localStorage.setItem(this.draftKey, JSON.stringify({ updatedAt: Date.now(), values }));
                }
            } catch (e) {}
        },
        restoreDraft() {
            try {
                const raw = localStorage.getItem(this.draftKey);
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (!parsed || !parsed.values) return;
                for (const f of this.fields) {
                    if (Object.prototype.hasOwnProperty.call(parsed.values, f)) {
                        $wire.activityForm[f] = parsed.values[f];
                    }
                }
                this.isDirty = true;
                this.hasDraft = false;
            } catch (e) {}
        },
        discardDraft() {
            try { localStorage.removeItem(this.draftKey); } catch (e) {}
            this.hasDraft = false;
        },
        clearDraft(key) {
            try { localStorage.removeItem(key || this.draftKey); } catch (e) {}
            this.isDirty = false;
            this.hasDraft = false;
        },
        requestClose() {
            if (this.isDirty && !window.confirm('Tienes cambios sin guardar. ¿Deseas cerrar el formulario?')) {
                return;
            }
            $wire.close();
        }
     }"
     x-on:activity-form-saved.window="clearDraft($event.detail?.draftKey)"
     @keydown.window.ctrl.s.prevent="$wire.save()"
     @keydown.window.meta.s.prevent="$wire.save()"
     @keydown.window.escape="requestClose()">

    {{-- Backdrop --}}
    <div class="fixed inset-0 bg-black/70 backdrop-blur-sm" @click="requestClose()"></div>

    {{-- Modal panel --}}
    <div class="relative min-h-screen flex items-center justify-center transition-all duration-200"
         :class="isFullscreen ? 'p-0' : 'p-4'">
        <div class="relative bg-gray-900 border border-white/10 shadow-2xl overflow-hidden flex flex-col transition-all duration-200"
             :class="isFullscreen ? 'w-screen h-screen max-w-none rounded-none' : 'w-full max-w-6xl rounded-lg'">

            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-2.5 border-b border-white/5 bg-gray-800/50 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $isEdit ? 'bg-amber-500/10' : 'bg-emerald-500/10' }}">
                        @if($isEdit)
                            <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        @else
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider truncate">
                                {{ $isEdit ? 'Editar Actividad' : 'Registro de la Actividad' }}
                            </h3>
                            <span x-show="isDirty" x-cloak
                                  class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                Sin guardar
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 truncate">
                            {{ $pevaluacion->pensum?->asignatura?->name ?? 'Asignatura' }} —
                            {{ $pevaluacion->pensum?->grado?->name }} {{ $pevaluacion->seccion?->name }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button"
                        @click="isFullscreen = !isFullscreen"
                        :title="isFullscreen ? 'Salir de pantalla completa' : 'Expandir a pantalla completa'"
                        class="p-1.5 text-gray-400 hover:text-white hover:bg-white/5 rounded-lg transition-all duration-200">
                        <svg x-show="!isFullscreen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                        </svg>
                        <svg x-show="isFullscreen" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4m0 5H4m5 0L3 3m12 6h5m-5 0V4m0 5l6-6M9 15H4m5 0v5m0-5l-6 6m12-6h5m-5 0v5m0-5l6 6"></path>
                        </svg>
                    </button>
                    <button type="button" @click="requestClose()"
                        title="Cerrar (Esc)"
                        class="p-1.5 text-gray-500 hover:text-white hover:bg-white/5 rounded-lg transition-all duration-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Body: draft recovery banner + form fields --}}
            <div class="px-4 sm:px-6 py-5 overflow-y-auto"
                 :class="isFullscreen ? 'flex-1' : 'max-h-[72vh]'"
                 @input="markDirtyAndScheduleDraft()"
                 @change="markDirtyAndScheduleDraft()">

                {{-- Banner de recuperación de borrador local --}}
                <div x-show="hasDraft" x-cloak
                     class="mb-4 px-3.5 py-2.5 rounded-lg bg-amber-500/10 border border-amber-500/25 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-xs text-amber-200">
                        <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>
                            Se encontró un borrador local sin guardar<template x-if="draftSavedAt"><span> (<span x-text="draftSavedAt"></span>)</span></template>.
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="restoreDraft()"
                            class="px-2.5 py-1 rounded text-[11px] font-bold bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/30 transition-colors">
                            Restaurar borrador
                        </button>
                        <button type="button" @click="discardDraft()"
                            class="px-2.5 py-1 rounded text-[11px] font-bold bg-gray-800/60 hover:bg-gray-700 text-gray-400 border border-white/10 transition-colors">
                            Descartar
                        </button>
                    </div>
                </div>

                @include('livewire.profesor.activity.form.fields')
            </div>

            {{-- Footer --}}
            <div class="px-6 py-2.5 border-t border-white/5 bg-gray-800/30 flex items-center justify-between gap-3 shrink-0">
                <button type="button" @click="requestClose()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold bg-gray-700/50 text-gray-300 hover:bg-gray-700 border border-white/10 transition-all duration-200">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                    Cancelar
                </button>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-[10px] text-gray-500 font-mono">Ctrl+S para guardar</span>
                    <button type="button" wire:click="save"
                        wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-xs font-bold {{ $isEdit ? 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 hover:text-emerald-300 border border-emerald-500/20' : 'bg-emerald-600 hover:bg-emerald-500 text-white border border-emerald-400/20' }} transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg wire:loading.remove wire:target="save" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <svg wire:loading wire:target="save" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="save">{{ $isEdit ? 'Guardar Cambios' : 'Guardar' }}</span>
                        <span wire:loading wire:target="save">Guardando...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
