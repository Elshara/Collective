<?php
namespace Collective;

/**
 * Returns the kinds of ideas that somebody may import: name => title. The rules of the network count here as well.
 *
 *     $kinds = Import::kinds(ada());
 *     [isset($kinds['article']), isset($kinds['comment']), isset($kinds['space']), isset($kinds['job']), isset($kinds['person'])]  →  [true, true, true, false, false]
 *     isset(Import::kinds(cora())['person'])  →  true
 *     [isset($kinds['step']), isset($kinds['lesson'])]  →  [true, false]
 */
return static function (Person $person): array {
    $kinds = [];
    // What still lies on the shelf can come along if somebody may take it from there, see start.php
    foreach (Kind::used() + ($person->may('switch_kind') ? array_filter(Kind::library(), static fn ($kind) => $kind->on) : []) as $name => $kind) { if ($person->may('publish', Idea::make($name, [], $person))) { $kinds[$name] = $kind->called('Many'); } }
    // What is made for something comes along where that can be there: a step with projects, a lesson with courses
    foreach (Kinds::all() as $name => $kind) { if (array_intersect_key(array_flip((array) $kind->places), $kinds) && $person->may('publish', Idea::make($name, [], $person))) { $kinds[$name] = $kind->called('Many'); } }
    $kinds['comment'] = Kinds::get('comment')->called('Many');
    if (Kind::isOn(Kinds::get('space')) && $person->may('publish', Idea::make('space', [], $person))) { $kinds['space'] = t('Spaces'); }
    $kinds['profile'] = t('Take it over, where mine is empty');
    if (in_array('administrator', $person->rank(), true)) {
        $kinds['person'] = t('Members');
        $kinds['link'] = t('Take over');
        foreach (Words::KINDS as $name) { $kinds[$name] = Kinds::get($name)->called('Many'); }
    }
    if (in_array('owner', $person->rank(), true)) { $kinds['settings'] = t('Take over'); }
    return $kinds;
};
