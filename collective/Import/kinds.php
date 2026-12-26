<?php
namespace Collective;

/**
 * Returns the kinds of ideas that somebody may import: name => title. The rules of the network count here as well.
 *
 *     $kinds = Import::kinds(ada());
 *     [isset($kinds['article']), isset($kinds['comment']), isset($kinds['space']), isset($kinds['job']), isset($kinds['person'])]  →  [true, true, true, false, false]
 *     isset(Import::kinds(cora())['person'])  →  true
 */
return static function (Person $person): array {
    $kinds = [];
    foreach (Kind::used() as $name => $kind) { if ($person->may('publish', Idea::make($name, [], $person))) { $kinds[$name] = $kind->called('Many'); } }
    $kinds['comment'] = Kinds::get('comment')->called('Many');
    if ($person->may('publish', Idea::make('space', [], $person))) { $kinds['space'] = t('Spaces'); }
    $kinds['profile'] = t('Take it over, where mine is empty');
    if (in_array('administrator', $person->rank(), true)) {
        $kinds['person'] = t('Members');
        $kinds['link'] = t('Take over');
        foreach (Words::KINDS as $name) { $kinds[$name] = Kinds::get($name)->called('Many'); }
    }
    if (in_array('owner', $person->rank(), true)) { $kinds['settings'] = t('Take over'); }
    return $kinds;
};
