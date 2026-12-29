<?php
namespace Collective;

/**
 * Asks which formats are to be there, or which of them shall go. Those with which something would change stand first.
 *
 *     Kind::blank(); Person::current(olivia());
 *     $asks = static fn (array $values = []) => Action::fields(Actions::get('switch_kind'), [], $values)['kind'];
 *     [$asks()->ask, isset($asks()->options()['photo']), isset($asks()->options()['post']), $asks(['state' => 'off'])->options()]  →  ['Which formats do you want?', true, true, []]
 *     Setting::set('kinds', ['photo' => true] + Setting::get('kinds'));
 *     [isset($asks()->options()['photo']), array_keys($asks(['state' => 'off'])->options())]  →  [false, ['photo']]
 *
 * One that is there already is no mistake.
 *
 *     $asks(['kind' => 'photo'])->options()['photo']  →  'Photos'
 */
return function (array $ideas, array $values = []): array {
    $isOff = ($values['state'] ?? '') === 'off';
    $given = is_string($values['kind'] ?? null) ? preg_split('/\s*[,;\n]\s*/', $values['kind']) : (array) ($values['kind'] ?? []);
    $formats = array_filter(Kinds::all(), static fn ($kind) => Kind::isFormat($kind) && ($kind->on || ! $kind->idea) && (in_array($kind->name, $given, true) || ! $kind->places && Kind::isOn($kind) === $isOff));
    uasort($formats, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return Field::list([
        'kind' => ['type' => 'choices', 'icon' => 'shapes', 'title' => 'Formats', 'ask' => $isOff ? 'Which formats shall go?' : 'Which formats do you want?', 'help' => $isOff ? 'What people have added stays, and is there again as soon as the format is.' : 'Each of them can be changed later, like a format of your own.', 'required' => true, 'literal' => true,
            'options' => array_map(static fn ($kind) => $kind->called('Many'), $formats), 'icons' => array_map(static fn ($kind) => (string) $kind->icon, $formats), 'explains' => array_map(static fn ($kind) => Kind::about($kind), $formats)],
        'state' => ['type' => 'choice', 'title' => 'State', 'ask' => 'Shall they be there or go?', 'options' => ['on' => 'On', 'off' => 'Off'], 'default' => 'on', 'group' => 'More'],
    ]);
};
