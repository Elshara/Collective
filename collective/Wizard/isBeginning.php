<?php
namespace Collective;

/**
 * Returns whether a wizard shows its start page now, see begin.php. By itself it comes before the first of several questions, on the page of the function and as long as
 * something is open; from there, each question leads to the next one. Where the questions stand on another page, such as joining, and for whoever has switched it
 * off (see Choices/starts.php), it begins with the first question. The address ?step=_start always leads to it.
 *
 *     Person::current(ada());
 *     $is = static fn (string $kind, array $given = [], array $look = ['starts' => true]) => Wizard::of(Actions::get('publish'), [], ['kind' => $kind] + $given, $look)->isBeginning();
 *     [$is('event'), $is('event', ['step' => 'time']), $is('event', [], []), $is('album')]  →  [true, false, false, false]
 *     $ada = ada(); $ada->reading = ['starts' => '']; $ada->save(); Person::current($ada);
 *     [$is('event'), $is('event', ['step' => '_start'])]  →  [false, true]
 */
return function (Wizard $wizard): bool {
    if ($wizard->problems || $wizard->secret || $wizard->isAlone) { return false; }
    if ($wizard->at === '_start') { return (bool) $wizard->steps(); }
    return $wizard->at === '' && ! empty($wizard->look['starts']) && (Person::current()->reading['starts'] ?? true) && $wizard->hasStart() && $wizard->next() !== '';
};
