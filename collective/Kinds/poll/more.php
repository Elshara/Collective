<?php
namespace Collective;

/**
 * Shows who has chosen what, if the poll is not secret.
 *
 *     $poll = make('poll', ['options' => ['Red', 'Blue'], 'secret' => false]); Link::add(ben()->id, 'voted', $poll->id, '2');
 *     str_contains($poll->word()->more($poll), '<h3>Blue</h3>')  →  true
 *     $poll->secret = true;
 *     $poll->word()->more($poll)->isEmpty()  →  true
 */
return function (Thing $poll): Html {
    if ($poll->secret !== false && $poll->secret !== '0') { return Html::raw(''); }
    $people = [];
    foreach (Db::all('SELECT source, value FROM {link} WHERE target = ? AND relation = \'voted\' ORDER BY id LIMIT 500', [$poll->id]) as $row) { foreach (explode(',', $row['value']) as $n) { $people[(int) $n][] = (int) $row['source']; } }
    $parts = [];
    foreach (array_values((array) $poll->options) as $n => $option) { if (isset($people[$n + 1])) { $parts[] = Html::join([Html::h3($option), Html::ul(['class' => 'names'], array_map(static fn ($one) => Html::li(Html::a($one->title, ['href' => $one->url()])), Thing::many($people[$n + 1])))]); } }
    return $parts ? Html::details(['class' => 'more'], Html::summary(t('Who has chosen what')), $parts) : Html::raw('');
};
