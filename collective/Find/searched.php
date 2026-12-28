<?php
namespace Collective;

/**
 * Returns where somebody can search, for the page "Search": the name of a part => the kinds in it. "" means everything: all formats that are in
 * use, and the pages and lists that somebody has built.
 *
 *     $searched = Find::searched();
 *     [in_array('photo', $searched[''], true), in_array('page', $searched[''], true), in_array('text', $searched[''], true), $searched['photo'], $searched['people']]  →  [true, true, false, ['photo'], ['person']]
 *     isset(Find::searched()['spaces'])  →  true
 *     Setting::set('kinds', ['space' => false]);
 *     isset(Find::searched()['spaces'])  →  false
 */
return function (): array {
    $found = [...array_keys(Kind::used()), 'page', 'view'];
    $parts = ['' => $found, 'people' => ['person'], 'spaces' => ['space'], 'comments' => ['comment'], 'tags' => ['tag']];
    if (! Kind::isOn(Kinds::get('space'))) { unset($parts['spaces']); }
    foreach ($found as $name) { $parts[$name] ??= [$name]; }
    return $parts;
};
