<?php
namespace Collective;

/**
 * Says how much there is of each kind, as tally.php counts it. With more than three kinds only the sum is said.
 *
 *     Kind::amount(['photo' => 12, 'video' => 1])  →  '12 photos and 1 video'
 *     Kind::amount(['post' => 3, 'photo' => 2, 'video' => 1, 'event' => 1])  →  '7 ideas'
 *     Kind::amount([])  →  ''
 */
return function (array $tally): string {
    $tally = array_filter($tally, static fn ($number, $name) => $number && Kinds::exists($name), ARRAY_FILTER_USE_BOTH);
    if (count($tally) > 3) { return Text::count(array_sum($tally), 'One idea', '{n} ideas'); }
    return Text::list(array_map(static fn ($name, $number) => Kinds::get($name)->called('count', ['n' => $number]), array_keys($tally), $tally));
};
