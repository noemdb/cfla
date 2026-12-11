<?php

namespace App\Livewire\Profesor\Activity;

use App\Models\app\Academy\Activity;
use Livewire\Form;

class ActivityForm extends Form
{
    public ?string $finicial = null;

    public ?string $ffinal = null;

    public ?string $topic = null;

    public ?string $thematic = null;

    public ?string $references = null;

    /** @var string Almacena el campo completo concatenado (INICIO + DESARROLLO + CIERRE) */
    public ?string $teaching = null;

    /** @var string Sección INICIO de la enseñanza globalizada */
    public ?string $teachingStart = null;

    /** @var string Sección DESARROLLO de la enseñanza globalizada */
    public ?string $teachingContent = null;

    /** @var string Sección CIERRE de la enseñanza globalizada */
    public ?string $teachingEnd = null;

    public ?string $learning = null;

    public ?string $observations = null;

    public ?string $description = null;

    public ?int $pevaluacion_id = null;

    /**
     * Concatena los tres segmentos en el campo teaching completo.
     */
    public function composeTeaching(): ?string
    {
        $parts = [];
        if ($this->teachingStart !== null && trim($this->teachingStart) !== '') {
            $parts[] = 'INICIO: '.trim($this->teachingStart);
        }
        if ($this->teachingContent !== null && trim($this->teachingContent) !== '') {
            $parts[] = 'DESARROLLO: '.trim($this->teachingContent);
        }
        if ($this->teachingEnd !== null && trim($this->teachingEnd) !== '') {
            $parts[] = 'CIERRE: '.trim($this->teachingEnd);
        }

        return ! empty($parts) ? implode(' ', $parts) : null;
    }

    public function buildTeaching(): void
    {
        $this->teaching = $this->composeTeaching();
    }

    /**
     * Descompone el teaching completo en los tres segmentos.
     *
     * Solo reconoce los marcadores que produce {@see composeTeaching()}
     * ("INICIO:", "DESARROLLO:", "CIERRE:"), en ese orden, y toma la primera
     * aparición de cada uno a partir del marcador anterior. Así el contenido
     * no se corrompe cuando el texto pedagógico menciona palabras sueltas como
     * "el inicio de la jornada", "durante el desarrollo" o "como cierre".
     */
    protected function parseTeaching(): void
    {
        $this->teachingStart = null;
        $this->teachingContent = null;
        $this->teachingEnd = null;

        $text = (string) $this->teaching;
        if (trim($text) === '') {
            return;
        }

        $labels = [
            'teachingStart' => 'INICIO',
            'teachingContent' => 'DESARROLLO',
            'teachingEnd' => 'CIERRE',
        ];

        // 1) Marcadores exactos en mayúsculas con dos puntos (formato canónico).
        // 2) Marcadores case-insensitive con dos puntos o guion (p. ej. "Inicio:", "Desarrollo:").
        // 3) Encabezados en línea propia (p. ej. "INICIO\n...\nDESARROLLO\n...\nCIERRE").
        $strategies = [
            fn (string $label) => '/\b'.preg_quote($label, '/').'\b\s*:\s*/u',
            fn (string $label) => '/\b'.preg_quote($label, '/').'\b\s*[:\-]\s*/iu',
            fn (string $label) => '/(?:^|\R)\s*'.preg_quote($label, '/').'\s*(?:\R|$)/iu',
        ];

        $bestFound = [];
        foreach ($strategies as $patternBuilder) {
            $candidate = [];
            $cursor = 0;
            foreach ($labels as $property => $label) {
                $pattern = $patternBuilder($label);
                if (preg_match($pattern, $text, $matches, PREG_OFFSET_CAPTURE, $cursor)) {
                    $candidate[$property] = [
                        'marker_start' => $matches[0][1],
                        'content_start' => $matches[0][1] + strlen($matches[0][0]),
                    ];
                    $cursor = $candidate[$property]['content_start'];
                }
            }

            if (count($candidate) > count($bestFound)) {
                $bestFound = $candidate;
            }

            // Si ya encontramos los tres marcadores con la estrategia más estricta, parar.
            if (count($bestFound) === count($labels)) {
                break;
            }
        }

        $found = $bestFound;

        // 4) Fallback para actividades legacy sin marcadores (p. ej. s2526):
        // conservar el texto íntegro en DESARROLLO en lugar de perderlo.
        if (empty($found)) {
            $this->teachingContent = trim($text);

            return;
        }

        $order = array_keys($labels);
        $firstMarkerStart = null;

        foreach ($order as $index => $property) {
            if (! isset($found[$property])) {
                continue;
            }

            if ($firstMarkerStart === null) {
                $firstMarkerStart = $found[$property]['marker_start'];
            }

            $start = $found[$property]['content_start'];
            $end = strlen($text);
            foreach ($order as $nextIndex => $nextProperty) {
                if ($nextIndex > $index && isset($found[$nextProperty])) {
                    $end = $found[$nextProperty]['marker_start'];
                    break;
                }
            }

            $this->{$property} = trim(substr($text, $start, $end - $start));
        }

        // Nunca descartar texto previo al primer marcador encontrado
        // (p. ej. encabezados como "ORACIÓN:", typo "INCIO:" o actividades que solo tienen "CIERRE:").
        if ($firstMarkerStart !== null && $firstMarkerStart > 0) {
            $prefix = trim(substr($text, 0, $firstMarkerStart));
            if ($prefix !== '') {
                if ($this->teachingStart === null || $this->teachingStart === '') {
                    $this->teachingStart = $prefix;
                } else {
                    $this->teachingStart = $prefix."\n".$this->teachingStart;
                }
            }
        }
    }

    public function rules()
    {
        return [
            'finicial' => 'required|date',
            'ffinal' => 'required|date',
            'topic' => 'required|string',
            'thematic' => 'required|string',
            'references' => 'required|string',
            'teachingStart' => 'required|string',
            'teachingContent' => 'required|string',
            'teachingEnd' => 'required|string',
            'teaching' => 'nullable|string|max:30000',
            'learning' => 'nullable|string',
            'observations' => 'required|string',
            'description' => 'nullable|string',
        ];
    }

    public function messages()
    {
        return [
            'teaching.max' => 'La enseñanza no debe superar los 30000 caracteres. Sintetiza el contenido (inicio, desarrollo y cierre).',
        ];
    }

    public function validationAttributes()
    {
        $comments = $this->getComponent()->list_comment ?? [];

        return [
            'finicial' => $comments['finicial'] ?? 'Fecha Inicial',
            'ffinal' => $comments['ffinal'] ?? 'Fecha Final',
            'topic' => $comments['topic'] ?? 'Tema',
            'thematic' => $comments['thematic'] ?? 'Tejido Temático',
            'references' => $comments['references'] ?? 'Referentes',
            'teachingStart' => $comments['teaching'] ?? 'INICIO - Enseñanza / Actividad Globalizada',
            'teachingContent' => $comments['teaching'] ?? 'DESARROLLO - Enseñanza / Actividad Globalizada',
            'teachingEnd' => $comments['teaching'] ?? 'CIERRE - Enseñanza / Actividad Globalizada',
            'learning' => $comments['learning'] ?? 'Aprendizaje',
            'observations' => $comments['observations'] ?? 'Observaciones',
            'description' => $comments['description'] ?? 'Actividad Evaluativa',
        ];
    }

    /**
     * Poblar el formulario desde un modelo Activity existente.
     */
    public function fillFromModel(Activity $activity): static
    {
        $this->finicial = $activity->finicial?->format('Y-m-d');
        $this->ffinal = $activity->ffinal?->format('Y-m-d');
        $this->topic = $activity->topic;
        $this->thematic = $activity->thematic;
        $this->references = $activity->references;
        $this->teaching = $activity->teaching;
        $this->parseTeaching();
        $this->learning = $activity->learning;
        $this->observations = $activity->observations;
        $this->description = $activity->description;
        $this->pevaluacion_id = $activity->pevaluacion_id;

        return $this;
    }

    /**
     * Poblar el formulario desde un array de datos (usado para copiar desde s2526).
     */
    public function fillFromArray(array $data): static
    {
        $this->finicial = $data['finicial'] ?? null;
        $this->ffinal = $data['ffinal'] ?? null;
        $this->topic = $data['topic'] ?? null;
        $this->thematic = $data['thematic'] ?? null;
        $this->references = $data['references'] ?? null;
        $this->teaching = $data['teaching'] ?? null;
        $this->parseTeaching();
        $this->learning = $data['learning'] ?? null;
        $this->observations = $data['observations'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->pevaluacion_id = $data['pevaluacion_id'] ?? null;

        return $this;
    }

    /**
     * Escribir los valores del formulario a un modelo Activity.
     */
    public function applyToModel(Activity $activity): Activity
    {
        // Construir el teaching completo desde los tres segmentos
        $this->buildTeaching();

        $activity->finicial = $this->finicial;
        $activity->ffinal = $this->ffinal;
        $activity->topic = $this->topic;
        $activity->thematic = $this->thematic;
        $activity->references = $this->references;
        $activity->teaching = ($this->teaching === '') ? null : $this->teaching;
        $activity->learning = ($this->learning === '') ? null : $this->learning;
        $activity->observations = $this->observations;
        $activity->description = ($this->description === '') ? null : $this->description;

        if ($this->pevaluacion_id) {
            $activity->pevaluacion_id = $this->pevaluacion_id;
        }

        return $activity;
    }
}
