<?php
namespace Collective;

/**
 * Returns what is being done, as the title of a page says it.
 *
 *     Wizard::of(Actions::get('report'), [make('post')])->title()  →  'Report'
 *     Wizard::of(Actions::get('publish'), [], ['kind' => 'event'])->title()  →  'New event'
 */
return function (Wizard $wizard): string {
    [$action, $ideas] = [$wizard->action, $wizard->ideas];
    $kind = $action->on === 'kind' ? Kinds::find((string) ($wizard->given['kind'] ?? 'post')) : null;
    if ($kind) { return $kind->called('New'); }
    return (count($ideas) === 1 || $action->on === 'nothing') && $action->can('says') ? $action->says($ideas[0] ?? null, $wizard->given) : $action->called('Do', [], $ideas[0] ?? null);
};
