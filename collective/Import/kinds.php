<?php
namespace Collective;

/**
 * Returns the kinds of things that somebody may import: name => title. The rules of the network count here as well.
 *
 *     $kinds = Import::kinds(ada());
 *     [isset($kinds['article']), isset($kinds['comment']), isset($kinds['space']), isset($kinds['job']), isset($kinds['person'])]  →  [true, true, true, false, false]
 *     isset(Import::kinds(cora())['person'])  →  true
 */
return static function (Person $person): array {
    $kinds = [];
    foreach (Kind::used() as $name => $kind) { if ($person->may('publish', Thing::make($name, [], $person))) { $kinds[$name] = t((string) $kind->plural); } }
    $kinds['comment'] = t((string) Kinds::get('comment')->plural);
    if ($person->may('publish', Thing::make('space', [], $person))) { $kinds['space'] = t('Spaces'); }
    $kinds['profile'] = t('Take it over, where mine is empty');
    if (in_array('administrator', $person->rank(), true)) {
        $kinds['person'] = t('Members');
        $kinds['link'] = t('Take over');
        foreach (Words::KINDS as $name) { $kinds[$name] = t((string) Kinds::get($name)->plural); }
    }
    if (in_array('owner', $person->rank(), true)) { $kinds['settings'] = t('Take over'); }
    return $kinds;
};
