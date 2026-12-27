<?php
namespace Collective;

/**
 * Returns the last button: what it says, where it leads, and what goes along. Where each answer counts at once there is none, unless
 * something is still to be done, as with a draft.
 *
 *     Wizard::of(Actions::get('report'), [make('post')])->finish()['title']  →  'Report'
 *     Wizard::of(Actions::get('edit'), [make('post', ['state' => 'draft'], ada())])->finish()['to']  →  '/do/release'
 *     Wizard::of(Actions::get('edit'), [make('post')])->finish()  →  null
 */
return function (Wizard $wizard): ?array {
    [$action, $given] = [$wizard->action, $wizard->given];
    $own = $action->can('finish') ? $action->finish($wizard->ideas, $given) : null;
    if ($own || $wizard->keeps) { return $own; }
    $title = isset($wizard->look['button']) || $action->button ? t((string) ($wizard->look['button'] ?? $action->button)) : $action->called('Do');
    return ['title' => $title, 'to' => "/do/$action->name", 'sends' => array_diff_key($wizard->known(), ['here' => 0]) + ['_done' => 1]];
};
