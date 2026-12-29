<?php
namespace Collective;

/**
 * Returns what is asked when a network is set up: four questions and a colour. Everything else has an answer already and
 * is behind "More options".
 *
 *     $fields = Install::fields(Install::places([]));
 *     array_keys(array_filter($fields, fn ($field) => $field->required && ! $field->when))  →  ['name', 'owner', 'email', 'password']
 *     [$fields['data']->default, $fields['database']->group]  →  ['file', 'More']
 *     $places = Install::places([]); unset($places['file']);
 *     Install::fields($places)['database']->group  →  null
 */
return function (?array $places = null, bool $asksCode = false, ?bool $isOriginal = null): array {
    $places ??= Install::places();
    $best = (string) array_key_first($places);
    // A host on which a file cannot hold the data: the database is asked at once
    $group = $best === 'mysql' ? null : 'More';
    $facts = [
        'name' => ['title' => 'Name of the network', 'help' => 'For example “Garden Friends”. You can change it at any time.', 'required' => true, 'most' => 64, 'order' => 1],
        'owner' => ['title' => 'Your name', 'help' => 'As others will see it.', 'required' => true, 'most' => 100, 'fills' => 'name', 'order' => 2],
        'email' => ['type' => 'email', 'title' => 'Your e-mail address', 'help' => 'You sign in with it. Nobody else sees it.', 'required' => true, 'fills' => 'email', 'order' => 3],
        'password' => ['type' => 'password', 'title' => 'A new password', 'help' => 'At least 8 characters. Several words are easy to remember and hard to guess.', 'required' => true, 'order' => 4],
        'look' => ['type' => 'theme', 'title' => 'Colours', 'default' => 'garden', 'order' => 5],
        'formats' => ['type' => 'pick', 'title' => 'What is in it at first?', 'options' => ['none' => 'Nothing', 'all' => 'Everything ready-made'], 'explains' => ['none' => 'You build it yourself. Ready-made formats lie on a shelf, and you take one when you need it.', 'all' => 'Posts, photos, events, polls and many more are there from the beginning.'], 'default' => 'none', 'group' => 'More', 'order' => 39],
        'language' => ['type' => 'language', 'title' => 'Language', 'default' => Text::language(), 'group' => 'More', 'order' => 40],
        'time_zone' => ['type' => 'zone', 'title' => 'Time zone', 'default' => 'UTC', 'group' => 'More', 'order' => 41],
        'data' => ['type' => 'pick', 'title' => 'Where is the data kept?', 'options' => array_map(static fn ($place) => $place['title'], $places), 'explains' => array_map(static fn ($place) => $place['about'], $places), 'default' => $best, 'group' => $group, 'order' => 20],
    ];
    foreach (Databases::all() as $kind) {
        foreach ((array) $kind->fields as $name => $of) { $facts[$name] = $of + ['when' => [['data', 'is', $kind->name]], 'group' => $group, 'order' => 21 + count($facts) / 100]; }
    }
    if ($asksCode) { $facts['code'] = Install::proof('These files were uploaded a while ago.'); }
    // Its look, its features and its language are steps of its own, once it is there
    if ($isOriginal ?? Install::isOriginal()) { $facts = array_diff_key($facts, ['look' => 0, 'formats' => 0, 'language' => 0]); }
    return Field::list($facts);
};
