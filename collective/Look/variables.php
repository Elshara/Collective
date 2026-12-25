<?php
namespace Collective;

/**
 * Writes a look as variables for the style sheets. Colours on which white cannot be read get dark letters.
 *
 *     $css = Look::variables(['accent' => '#1d6b52', 'accent_dark' => '#79d2b2', 'round' => 8, 'font' => 'serif']);
 *     [str_contains($css, '--accent:#1d6b52'), str_contains($css, '--on-accent:#fff'), str_contains($css, '--on-accent-dark:#111'), str_contains($css, '--round:8px')]  →  [true, true, true, true]
 *     str_contains(Look::variables(['accent' => 'red;}body{display:none']), 'display:none')  →  false
 */
return function (array $look): string {
    $fonts = ['serif' => '"Iowan Old Style", Palatino, "Palatino Linotype", Georgia, "Noto Serif", serif', 'rounded' => 'ui-rounded, "Hiragino Maru Gothic ProN", Quicksand, Nunito, "Varela Round", "Arial Rounded MT Bold", system-ui, sans-serif',
        'humanist' => 'Seravek, "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", source-sans-pro, sans-serif', 'typewriter' => 'ui-monospace, "Cascadia Code", Menlo, Consolas, "DejaVu Sans Mono", monospace', 'easy' => 'OpenDyslexic, "Atkinson Hyperlegible", Verdana, "DejaVu Sans", sans-serif'];
    $colour = static fn ($value) => is_string($value) && preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $value) ? strtolower($value) : null;
    $css = [];
    foreach (['accent' => 'accent', 'accent_dark' => 'accent-dark'] as $name => $variable) {
        if ($value = $colour($look[$name] ?? null)) { $css["--$variable"] = $value; $css["--on-$variable"] = Look::contrast($value, '#fff') >= 4.5 ? '#fff' : '#111'; }
    }
    if ($value = $colour($look['hue'] ?? null)) { $css['--hue'] = $value; }
    if (is_numeric($look['round'] ?? null)) { $css['--round'] = max(0, min(32, (int) $look['round'])) . 'px'; }
    if (is_numeric($look['scale'] ?? null)) { $css['--scale'] = max(.8, min(2, (float) $look['scale'])); }
    foreach (['font' => '--font', 'head_font' => '--head-font'] as $name => $variable) { if (isset($fonts[$look[$name] ?? ''])) { $css[$variable] = $fonts[$look[$name]]; } }
    $text = ':root{' . implode(';', array_map(static fn ($name, $value) => "$name:$value", array_keys($css), $css)) . '}';
    $own = (string) ($look['css'] ?? '');
    return $text . ($own === '' ? '' : "\n" . str_ireplace('</', '<\/', $own));
};
