<?php
namespace Collective;

/**
 * Lists the guests of an event, for those who may see them.
 *
 *     $event = make('event', ['time' => ['from' => time() + 9000]], ada()); Link::add(ben()->id, 'attends', $event->id, 'yes', 1);
 *     $html = (string) $event->word()->more($event);
 *     [str_contains($html, 'They come'), str_contains($html, 'and one more')]  →  [true, true]
 */
return function (Thing $event): Html {
    $person = Person::current();
    if (! $event->word()->showsGuests($event, $person)) { return Html::raw(''); }
    $isHost = $person->id && ($event->person === $person->id || $person->may('edit', $event));
    $guests = [];
    foreach (Db::all('SELECT source, value, number FROM {link} WHERE target = ? AND relation = \'attends\' ORDER BY id LIMIT 1000', [$event->id]) as $row) { $guests[$row['value']][(int) $row['source']] = (int) $row['number']; }
    $parts = [];
    foreach (['yes' => t('They come'), 'maybe' => t('Maybe')] + ($isHost ? ['waits' => t('Waiting list'), 'no' => t('They cannot come')] : []) as $value => $title) {
        if (empty($guests[$value])) { continue; }
        $parts[] = Html::join([Html::h3($title, ' ', Html::small(Text::number(count($guests[$value])), ['class' => 'muted'])), Html::ul(['class' => 'names'], array_map(static fn ($one) => Html::li(Thing::avatar($one, 'small', false), Html::a($one->title, ['href' => $one->url()]), $guests[$value][$one->id] ? Html::small(' ', Text::count($guests[$value][$one->id], 'and one more', 'and {n} more'), ['class' => 'muted']) : null), Thing::many(array_keys($guests[$value]))))]);
    }
    return $parts ? Html::section(['class' => 'guests', 'id' => 'guests'], Html::h2(t('Guests')), $parts) : Html::raw('');
};
