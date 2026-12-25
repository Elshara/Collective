<?php
namespace Collective;

/**
 * Returns how a page looks: the choice of the owner, changed by the choice of the person who looks at it, and on the page
 * of a person or a space by theirs.
 *
 *     Look::of()['accent']  →  '#1d6b52'
 *     Setting::set('look', ['theme' => 'harbor']);
 *     Look::of()['accent'] === Looks::get('harbor')->accent  →  true
 */
return function (?Page $page = null): array {
    $look = ['theme' => 'garden', 'tone' => 'auto'];
    $space = $page?->thing ? Space::around($page->thing) : null;
    foreach ([Setting::get('look', []), $space?->look, $page?->thing?->kind === 'person' ? $page->thing->look : null] as $choice) { $look = array_filter((array) $choice, static fn ($value) => $value !== null && $value !== '') + $look; }
    // How large the letters are and whether it is dark is up to whoever reads
    $own = array_intersect_key((array) Person::current()->reading, array_flip(['tone', 'scale', 'font']));
    $look = array_filter($own, static fn ($value) => $value !== null && $value !== '') + $look;
    $theme = Looks::find((string) $look['theme']) ?? Looks::get('garden');
    foreach (['accent', 'accent_dark', 'hue', 'font', 'head_font', 'round', 'ground', 'card', 'tone'] as $fact) { if (! isset($look[$fact]) || $fact === 'tone' && $look['tone'] === 'auto') { $look[$fact] = $theme->$fact ?? $look[$fact] ?? null; } }
    return $look;
};
