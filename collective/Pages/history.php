<?php
namespace Collective;

return ['title' => 'History', 'icon' => 'history', 'who' => ['member'], 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $person = Person::current();
    $idea = Idea::get((int) (is_scalar($page->query['idea'] ?? null) ? $page->query['idea'] : 0));
    if (! $idea || ! $person->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    if (! $person->may('look_back', $idea)) { throw new Problem(t('Earlier versions are only for those who look after it.'), '', 403); }
    $page->trail = [$idea->url() => $idea->headline(60)];
    $mayUndo = $person->may('edit', $idea);
    return Html::section(['class' => 'card'], History::show(History::of(['idea' => $idea->id, 'for' => $person], 100), $mayUndo));
}];
