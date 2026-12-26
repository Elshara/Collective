<?php
namespace Collective;

/**
 * Returns what a tool puts around a text, for each way of writing; {} is the place of the text.
 *
 *     Tool::signs(Tools::get('tip'))['markdown']  →  "> [!TIP]\n> {}"
 *     Tool::signs(Tools::get('center'))['bbcode']  →  '[center]{}[/center]'
 *     Tool::signs(Tools::get('undo'))  →  []
 */
return function (Word $tool): array {
    $of = static function (string $what, string $inside): string { [$name, $classes] = explode('.', $what, 2) + [1 => '']; return "<$name" . ($classes === '' ? '' : ' class="' . strtr($classes, '.', ' ') . '"') . ">$inside</$name>"; };
    $html = match (true) {
        (bool) $tool->mark => $of($tool->mark, 'XTEXTX'),
        (bool) $tool->style && isset($tool->style[1]) => "<span style=\"{$tool->style[0]}:{$tool->style[1]}\">XTEXTX</span>",
        (bool) $tool->line && isset($tool->line[1]) => "<p style=\"{$tool->line[0]}:{$tool->line[1]}\">XTEXTX</p>",
        (bool) $tool->block => $of($tool->block, 'XTEXTX'),
        (bool) $tool->around => $of($tool->around, ($tool->around === 'details' ? '<summary>' . htmlspecialchars(t('Show more')) . '</summary>' : '') . '<p>XTEXTX</p>'),
        (bool) $tool->list => $of($tool->list, '<li>' . (str_contains($tool->list, 'checklist') ? '<input type="checkbox" disabled> ' : '') . 'XTEXTX</li>'),
        is_string($tool->html) => str_replace('{}', 'XTEXTX', $tool->html),
        default => '',
    };
    if ($html === '') { return []; }
    $signs = [];
    foreach (['html', 'markdown', 'bbcode'] as $format) { $signs[$format] = str_replace('XTEXTX', '{}', trim($format === 'html' ? $html : Markup::written(Markup::clean($html), $format))); }
    return $signs;
};
