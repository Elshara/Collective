<?php
namespace Collective;

/**
 * Returns what can be made of a text, the most likely first. Each offer has a title and an icon, says a few words more, and
 * either "sends" something to the action "build" or has the "address" of something to look at.
 *
 *     Person::current(ada()); $names = static fn ($words) => array_map(static fn ($one) => $one['sends']['kind'] ?? $one['address'], Talk::offers($words));
 *     array_slice($names('Why do the leaves turn yellow?'), 0, 2)  →  ['question', 'post']
 *     [$names('Picnic tomorrow 14:00')[0], $names("What do we sow?\n- Tomatoes\n- Peppers")[0], $names('I grow ___ here')[0]]  →  ['event', 'poll', 'sentence']
 *     Talk::offers('Make an album called Summer 2030')[0]['sends']  →  ['kind' => 'album', 'words' => 'Summer 2030']
 *     in_array('/search?words=roses', $names('roses'), true)  →  true
 *     Template::keep(make('event', ['title' => 'Tea'], ada()), 'Weekly tea');
 *     Talk::offers('Weekly tea tomorrow 15:00')[0]['sends']['words']  →  'tomorrow 15:00'
 */
return function (string $words, int $most = 5): array {
    $person = Person::current();
    $signs = Talk::signs($words);
    $says = static function (Word $kind, array $signs): string {
        $fields = Field::all($kind->name);
        if ($signs['when'] && array_filter($fields, static fn ($field) => $field->type()->is('span'))) { return trim(strip_tags((string) (new Field('time', ['type' => 'span']))->show($signs['when']['time'], Idea::make('event')))); }
        if (count($signs['list']) > 1 && in_array($kind->name, ['poll', 'project'], true)) { return Text::count(count($signs['list']), $kind->name === 'poll' ? 'with one answer to choose from' : 'with one step', $kind->name === 'poll' ? 'with {n} answers to choose from' : 'with {n} steps'); }
        if ($signs['isName'] && ! empty($fields['title']?->required)) { return t('with the name “{name}”', ['name' => $signs['first']]); }
        return Text::excerpt(htmlspecialchars(t((string) $kind->about)), 90);
    };
    $offers = [];
    // A template whose name somebody has written goes first, with what follows its name
    if ($kept = Template::meant($words)) { $offers[] = ['title' => $kept[0]['title'], 'icon' => $kept[0]['icon'], 'says' => t('begin with this template: {kind}', ['kind' => $kept[0]['kind']->called('One')]), 'sends' => ['template' => $kept[0]['name'], 'words' => $kept[1]]]; }
    if ($meant = Talk::meant($words)) { $offers[] = ['title' => $meant['kind']->called('One'), 'icon' => $meant['kind']->icon, 'says' => $meant['words'] === '' ? '' : $says($meant['kind'], Talk::signs($meant['words'])), 'sends' => ['kind' => $meant['kind']->name, 'words' => $meant['words']]]; }
    $rated = [];
    // What is on the shelf only counts for those who may take it, and if it fits well or there is nothing else yet
    $used = Kind::used();
    $shelf = $person->may('switch_kind') ? Kind::library() : [];
    foreach ($used + ($used ? ['space' => Kinds::get('space')] : []) + $shelf as $name => $kind) {
        $rate = $kind->can('heard') ? (float) $kind->heard($signs) : 0.0;
        if ($rate >= (isset($shelf[$name]) && $used ? .6 : .25) && $name !== ($meant['kind']->name ?? '') && $person->may('publish', $name)) { $rated[$name] = $rate; }
    }
    arsort($rated);
    if ($meant) { $rated = array_slice($rated, 0, 1); } // whoever names it wants it
    $found = $meant ? [] : Talk::found($words);
    foreach (array_slice(array_keys($rated), 0, $found ? 2 : $most - count($offers)) as $name) { $kind = Kinds::get($name); $offers[] = ['title' => $kind->called('One'), 'icon' => $kind->icon, 'says' => trim((isset($shelf[$name]) ? t('ready-made') . ' · ' : '') . $says($kind, $signs), ' ·'), 'sends' => ['kind' => $name, 'words' => $signs['words']]]; }
    if (! $meant && $person->may('shape')) { $offers[] = ['title' => t('Something of my own'), 'icon' => 'shapes', 'says' => t('a new format, with a few blanks to fill in'), 'sends' => ['own' => '1', 'words' => $signs['words']]]; }
    // A few words that sound like a setting: that comes first, unless the text says more
    $offers = ($rated[array_key_first($rated)] ?? 0) < .6 && ! $meant ? [...$found, ...$offers] : [...$offers, ...$found];
    if ($signs['lines'] === 1 && $signs['length'] < 50 && ! $signs['hasBlank'] && $signs['address'] === '') { $offers[] = ['title' => t('Look for it'), 'icon' => 'search', 'says' => t('everything that contains “{words}”', ['words' => $signs['words']]), 'address' => '/search?words=' . rawurlencode($signs['words'])]; }
    return $offers;
};
