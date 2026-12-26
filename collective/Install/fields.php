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
return function (?array $places = null, bool $asksCode = false): array {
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
        'language' => ['type' => 'language', 'title' => 'Language', 'default' => Text::language(), 'group' => 'More', 'order' => 40],
        'time_zone' => ['type' => 'zone', 'title' => 'Time zone', 'default' => 'UTC', 'group' => 'More', 'order' => 41],
        'data' => ['type' => 'pick', 'title' => 'Where is the data kept?', 'options' => array_map(static fn ($place) => $place['title'], $places), 'explains' => array_map(static fn ($place) => $place['about'], $places), 'default' => $best, 'group' => $group, 'order' => 20],
    ];
    foreach (Databases::all() as $kind) {
        foreach ((array) $kind->fields as $name => $of) { $facts[$name] = $of + ['when' => [['data', 'is', $kind->name]], 'group' => $group, 'order' => 21 + count($facts) / 100]; }
    }
    if ($asksCode) { $facts['code'] = ['title' => 'Code from the file', 'help' => t('These files were uploaded a while ago. To show that the website is yours, open “{file}” in the file manager of your host, and copy the code.', ['file' => basename(dirname(Install::codePath())) . '/' . basename(Install::codePath())]), 'required' => true, 'most' => 20, 'fills' => 'off', 'order' => 30]; }
    return Field::list($facts);
};
