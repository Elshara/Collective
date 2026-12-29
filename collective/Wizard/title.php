<?php
namespace Collective;

/**
 * Returns what is being done, as the title of a page says it.
 *
 *     Wizard::of(Actions::get('report'), [make('post')])->title()  →  'Report'
 *     Wizard::of(Actions::get('publish'), [], ['kind' => 'event'])->title()  →  'New event'
 *     [Wizard::of(Actions::get('edit'), [make('event', ['state' => 'draft'])])->title(), Wizard::of(Actions::get('edit'), [make('event')])->title()]  →  ['New event', 'Edit']
 *     Wizard::of(Actions::get('publish'), [], ['kind' => 'toolbar', 'stands' => 'bar'])->title()  →  'The menu at the top'
 */
return function (Wizard $wizard): string {
    [$action, $ideas] = [$wizard->action, $wizard->ideas];
    $kind = $action->on === 'kind' ? Kinds::find((string) ($wizard->given['kind'] ?? 'post')) : null;
    // What can have one name only is called by it from the beginning, such as the menu at the top
    $fixed = static fn (string $kind, ?Idea $place, array $values) => ($title = Field::askedIn($kind, $place, $values)['title'] ?? null)?->isFixed ? (string) $title->default : '';
    if ($kind) { return $fixed($kind->name, Idea::get((int) ($wizard->given['place'] ?? 0)), $wizard->given) ?: $kind->called('New'); }
    // What nobody else has seen yet is still being made
    if ($action->name === 'edit' && count($ideas) === 1 && $ideas[0]->state === 'draft') { return $fixed($ideas[0]->kind, $ideas[0]->place ? Idea::get($ideas[0]->place) : null, $ideas[0]->data + $ideas[0]->row()) ?: $ideas[0]->word()->called('New'); }
    return (count($ideas) === 1 || $action->on === 'nothing') && $action->can('says') ? $action->says($ideas[0] ?? null, $wizard->given) : $action->called('Do', [], $ideas[0] ?? null);
};
