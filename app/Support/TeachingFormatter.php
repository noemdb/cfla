<?php

namespace App\Support;

/**
 * Fuente única de verdad para componer y descomponer el campo `activities.teaching`
 * en los tres momentos pedagógicos: INICIO, DESARROLLO y CIERRE.
 *
 * Mantiene la persistencia en una sola columna de texto plano (100% compatible con
 * PDFs, búsquedas LIKE, LMS y registros históricos), usando doble salto de línea
 * (`\n\n`) como separador de bloque para evitar colisiones cuando el docente
 * escribe palabras como "DESARROLLO:" o "CIERRE:" dentro del contenido.
 */
final class TeachingFormatter
{
    public const SEPARATOR = "\n\n";

    /** @var array<int, string> */
    public const LABELS = ['INICIO', 'DESARROLLO', 'CIERRE'];

    /**
     * Concatena los tres segmentos en el formato canónico de `activities.teaching`.
     */
    public static function compose(?string $start, ?string $content, ?string $end): ?string
    {
        $parts = [];

        if ($start !== null && trim($start) !== '') {
            $parts[] = 'INICIO: '.trim($start);
        }

        if ($content !== null && trim($content) !== '') {
            $parts[] = 'DESARROLLO: '.trim($content);
        }

        if ($end !== null && trim($end) !== '') {
            $parts[] = 'CIERRE: '.trim($end);
        }

        return $parts !== [] ? implode(self::SEPARATOR, $parts) : null;
    }

    /**
     * Descompone `teaching` en modo estricto (solo marcadores en mayúsculas con `:`).
     *
     * Usado por `Activity::parseTeachingSections()`, `getTeachingSections()`,
     * `hasTeachingStructure()`, PDFs, Planificación, LMS y evaluadores de calidad:
     * no acepta palabras sueltas en minúscula como marcadores válidos y soporta
     * marcadores fuera de orden documental.
     *
     * @return array{sections: array<string, string>, missing: array<int, string>}
     */
    public static function parseStrict(?string $teaching): array
    {
        $text = (string) $teaching;

        if (trim($text) === '') {
            return ['sections' => [], 'missing' => self::LABELS];
        }

        $strategies = self::strictStrategies();
        $bestFound = [];

        foreach ($strategies as $patternBuilder) {
            $candidate = [];
            foreach (self::LABELS as $label) {
                $pattern = $patternBuilder($label);
                if (preg_match($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
                    $candidate[$label] = [
                        'marker_start' => $matches[0][1],
                        'content_start' => $matches[0][1] + strlen($matches[0][0]),
                    ];
                }
            }

            if (count($candidate) > count($bestFound)) {
                $bestFound = $candidate;
            }

            if (count($bestFound) === count(self::LABELS)) {
                break;
            }
        }

        if ($bestFound === []) {
            return ['sections' => [], 'missing' => self::LABELS];
        }

        // Orden documental: si los marcadores aparecen fuera de orden, cada
        // sección termina donde empieza el siguiente marcador encontrado.
        uasort($bestFound, fn (array $a, array $b) => $a['marker_start'] <=> $b['marker_start']);

        $ordered = array_keys($bestFound);
        $sections = [];

        foreach ($ordered as $index => $label) {
            $start = $bestFound[$label]['content_start'];
            $end = isset($ordered[$index + 1])
                ? $bestFound[$ordered[$index + 1]]['marker_start']
                : strlen($text);

            $sections[$label] = trim(substr($text, $start, $end - $start));
        }

        return [
            'sections' => $sections,
            'missing' => array_values(array_diff(self::LABELS, array_keys($sections))),
        ];
    }

    /**
     * Descompone `teaching` en modo tolerante para edición en formularios e IA.
     *
     * Prioriza los mismos niveles de anclaje que `parseStrict()`, pero añade
     * fallbacks para actividades legacy (case-insensitive, guion o encabezados
     * en línea propia) y garantiza que nunca se descarte texto previo al primer
     * marcador encontrado.
     *
     * @return array{INICIO: ?string, DESARROLLO: ?string, CIERRE: ?string}
     */
    public static function parseForEditing(?string $teaching): array
    {
        $result = [
            'INICIO' => null,
            'DESARROLLO' => null,
            'CIERRE' => null,
        ];

        $text = (string) $teaching;
        if (trim($text) === '') {
            return $result;
        }

        $strategies = array_merge(self::strictStrategies(), [
            // 4) Case-insensitive con dos puntos o guion (p. ej. "Inicio:", "Desarrollo -")
            fn (string $label) => '/\b'.preg_quote($label, '/').'\b\s*[:\-]\s*/iu',
            // 5) Encabezados en línea propia sin dos puntos (p. ej. "INICIO\n...\nDESARROLLO\n...")
            fn (string $label) => '/(?:^|\R)[ \t]*'.preg_quote($label, '/').'[ \t]*(?:\R|$)/iu',
        ]);

        $bestFound = [];
        foreach ($strategies as $patternBuilder) {
            $candidate = [];
            $cursor = 0;
            foreach (self::LABELS as $label) {
                $pattern = $patternBuilder($label);
                if (preg_match($pattern, $text, $matches, PREG_OFFSET_CAPTURE, $cursor)) {
                    $candidate[$label] = [
                        'marker_start' => $matches[0][1],
                        'content_start' => $matches[0][1] + strlen($matches[0][0]),
                    ];
                    $cursor = $candidate[$label]['content_start'];
                }
            }

            if (count($candidate) > count($bestFound)) {
                $bestFound = $candidate;
            }

            if (count($bestFound) === count(self::LABELS)) {
                break;
            }
        }

        // Fallback para actividades legacy sin marcadores: conservar todo en DESARROLLO.
        if ($bestFound === []) {
            $result['DESARROLLO'] = trim($text);

            return $result;
        }

        $firstMarkerStart = null;
        foreach (self::LABELS as $index => $label) {
            if (! isset($bestFound[$label])) {
                continue;
            }

            if ($firstMarkerStart === null) {
                $firstMarkerStart = $bestFound[$label]['marker_start'];
            }

            $start = $bestFound[$label]['content_start'];
            $end = strlen($text);
            foreach (self::LABELS as $nextIndex => $nextLabel) {
                if ($nextIndex > $index && isset($bestFound[$nextLabel])) {
                    $end = $bestFound[$nextLabel]['marker_start'];
                    break;
                }
            }

            $result[$label] = trim(substr($text, $start, $end - $start));
        }

        // Nunca descartar texto previo al primer marcador encontrado.
        if ($firstMarkerStart !== null && $firstMarkerStart > 0) {
            $prefix = trim(substr($text, 0, $firstMarkerStart));
            if ($prefix !== '') {
                if ($result['INICIO'] === null || $result['INICIO'] === '') {
                    $result['INICIO'] = $prefix;
                } else {
                    $result['INICIO'] = $prefix."\n".$result['INICIO'];
                }
            }
        }

        return $result;
    }

    /**
     * Estrategias estrictas (mayúsculas con `:`) ordenadas por prioridad de anclaje:
     * 1) Separador de bloque (`\n\n` o inicio de texto) — formato canónico nuevo.
     * 2) Inicio de línea simple (`\n` o inicio de texto).
     * 3) Inline (`\bLABEL\b\s*:`) — retrocompatibilidad con registros históricos.
     *
     * @return array<int, callable(string): string>
     */
    private static function strictStrategies(): array
    {
        return [
            fn (string $label) => '/(?:^|\R{2,})'.preg_quote($label, '/').':[ \t]*/u',
            fn (string $label) => '/(?:^|\R)[ \t]*'.preg_quote($label, '/').'[ \t]*:[ \t]*/u',
            fn (string $label) => '/\b'.preg_quote($label, '/').'\b\s*:\s*/u',
        ];
    }
}
