<?php
namespace Collective;

/**
 * Returns what is different in the way a list is shown from how it is anyway: this is all that has to be kept.
 *
 *     $view = View::at('/photos');
 *     Reader::find('Actions/set_view', 'how')($view, ['display' => 'table', 'sort' => $view->facts['sort'], 'size' => 20])  →  ['display' => 'table']
 *     Reader::find('Actions/set_view', 'how')($view, ['turn' => true, 'group' => 'tags'])  →  ['group' => 'tags', 'turn' => '1']
 */
return function (View $view, array $values): array {
    $usual = ['sort' => 'newest', 'display' => 'cards', 'group' => ''];
    $how = [];
    foreach ($usual as $name => $is) { if ((string) ($values[$name] ?? '') !== (string) ($view->facts[$name] ?? $is)) { $how[$name] = (string) ($values[$name] ?? ''); } }
    if (! empty($values['turn'])) { $how['turn'] = '1'; }
    if ((int) ($values['size'] ?? 20) !== 20) { $how['size'] = (string) (int) $values['size']; }
    return array_filter($how, static fn ($value) => $value !== '');
};
