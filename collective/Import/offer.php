<?php
namespace Collective;

/**
 * Lists everything that can be imported, and how people get it out of the other place.
 *
 *     $html = (string) Import::offer(ada());
 *     [str_contains($html, 'WordPress'), str_contains($html, 'Slack'), str_contains((string) Import::offer(cora()), 'Slack')]  →  [true, false, true]
 */
return static function (Person $person): Html {
    $cards = [];
    foreach (Import::formats() as $name => $word) {
        if ($word->roles && ! array_intersect((array) $word->roles, $person->rank())) { continue; }
        $cards[t((string) $word->title)] = Html::details(['class' => 'import-way', 'name' => 'ways', 'id' => "from-$name"], Html::summary(Icon::show($word->icon), Html::span(Html::b(t((string) $word->title)), Html::small(t((string) $word->takes)))),
            Html::ol(array_map(static fn ($step) => Html::li(t($step)), (array) $word->how)));
    }
    uksort($cards, 'strcasecmp');
    return Html::div(['class' => 'import-ways'], array_values($cards));
};
