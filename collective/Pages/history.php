<?php
namespace Collective;

return ['title' => 'History', 'icon' => 'history', 'who' => ['member'], 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $person = Person::current();
    $thing = Thing::get((int) (is_scalar($page->query['thing'] ?? null) ? $page->query['thing'] : 0));
    if (! $thing || ! $person->sees($thing) || ! $person->may('edit', $thing) && $thing->audience !== 'everyone') { throw new Problem(t('It does not exist any more.'), '', 404); }
    $page->trail = [$thing->url() => $thing->headline(60)];
    $mayUndo = $person->may('edit', $thing);
    return Html::section(['class' => 'card'], History::show(History::of(['thing' => $thing->id], 100), $mayUndo));
}];
