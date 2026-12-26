<?php
namespace Collective;

/**
 * Finds a word by any of its names: in the singular or plural, as the network calls it or as others do. Returns null if
 * nothing is called like that.
 *
 *     array_map(static fn ($name) => Name::find($name)?->name, ['photo', 'Photos', 'pictures', 'marketplace', 'members', 'follow', 'nonsense'])  →  ['photo', 'photo', 'photo', 'product', 'person', null, null]
 *     Name::find('following', 'Actions')->name  →  'follow'
 */
return function (string $name, string $folder = 'Kinds'): ?Word {
    $name = mb_strtolower(trim($name));
    if ($name === '') { return null; }
    $words = __NAMESPACE__ . "\\$folder";
    $second = null;
    foreach ($words::all() as $word) {
        $names = Name::given($word);
        $first = $folder === 'Actions' ? array_map(static fn ($form) => Name::derive($form, $names), ['do', 'doing', 'does', 'did', 'done']) : [Name::derive('one', $names), Name::derive('many', $names), Name::derive('section', $names)];
        if (in_array($name, array_map('mb_strtolower', $first), true) || $name === $word->name) { return $word; }
        foreach ((array) ($names['also'] ?? []) as $other) { if ($name === mb_strtolower($other) || $name === mb_strtolower(Name::derive('many', ['one' => $other]))) { $second ??= $word; } }
    }
    return $second;
};
