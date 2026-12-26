<?php
namespace Collective;

/**
 * Returns the forms of a name that somebody has given; all others are made from them. What a space calls it comes first,
 * then what the network calls it, then what the program calls it, translated. An action can have another name for one
 * kind of ideas: to reply is to comment, but to answer if it is a question.
 *
 *     Name::given(Kinds::get('photo'))  →  ['one' => 'photo', 'many' => 'photos', 'also' => ['picture', 'image', 'snapshot']]
 *     Name::given(Actions::get('follow'))['do']  →  'follow'
 *     Setting::set('names', ['Kinds/photo' => ['en' => ['one' => 'find', 'many' => 'finds']], 'Kinds/video' => ['de' => ['one' => 'Film']]]);
 *     [Name::given(Kinds::get('photo'))['many'], Name::given(Kinds::get('video'))['one']]  →  ['finds', 'video']
 *     Name::given(Kinds::get('photo'))['also']  →  ['picture', 'image', 'snapshot']
 *     Name::given(Actions::get('reply'), null, Kinds::get('question'))['many']  →  'answers'
 *     $space = make('space', ['names' => ['Kinds/photo' => ['en' => ['one' => 'bloom', 'many' => 'blooms']]]]);
 *     Name::given(Kinds::get('photo'), $space)['many']  →  'blooms'
 */
return function (Word $word, ?Space $space = null, ?Word $kind = null): array {
    $code = Text::language();
    $codes = array_unique([$code, strtok($code, '-')]);
    $names = [];
    // Whoever gives a new name does not say that its other forms are still as before
    $add = static function (array $given) use (&$names): void {
        $given = array_filter($given, static fn ($form) => $form !== '' && $form !== null && $form !== []);
        $names += isset($names['one']) || isset($names['many']) || isset($names['do']) ? array_intersect_key($given, ['also' => 0, 'section' => 0]) : $given;
    };
    $own = static function (?array $all) use ($add, $codes): void { foreach ($codes as $one) { $add((array) ($all[$one] ?? [])); } };
    // In the words of the program, in English: to be translated
    $translated = static function (array $forms, bool $isNoun): array {
        foreach ($forms as $form => $text) { $forms[$form] = is_string($text) && $text !== '' ? Name::lower(t($text), $isNoun) : null; }
        return $forms;
    };
    $isVerb = $word->folder === 'Actions';
    $id = "$word->folder/$word->name";
    $all = (array) Setting::get('names');
    if ($isVerb && $kind) {
        $own($space?->names["$id/$kind->name"] ?? null);
        $own($all["$id/$kind->name"] ?? null);
        $calls = (array) ($kind->calls[$word->name] ?? []);
        if (is_array(reset($calls))) { $own($calls); } else { $add($translated($calls, false)); }
    }
    $own($space?->names[$id] ?? null);
    $own($all[$id] ?? null);
    $said = (array) $word->names;
    $isByLanguage = is_array(reset($said));
    if ($isByLanguage) { $own($said); }
    $english = $isVerb ? ['do' => $word->title, 'undo' => $word->back, 'one' => $word->noun[0] ?? null, 'many' => $word->noun[1] ?? null]
        : ['one' => $word->folder === 'Roles' ? $word->one : $word->title, 'many' => $word->folder === 'Roles' ? $word->title : $word->plural, 'section' => $word->section];
    if (! $isByLanguage) { $english = $said + $english; }
    // Languages with several plurals and with genders say all of it at once: 'Photo|Photos' => ['Foto', 'Fotos', 'gender' => 'n']
    $forms = isset($english['one'], $english['many']) ? Text::translations()["$english[one]|$english[many]"] ?? null : null;
    $program = is_array($forms) ? ['one' => $forms[0], 'many' => $forms[1] ?? $forms[0], 'forms' => array_values(array_filter($forms, 'is_int', ARRAY_FILTER_USE_KEY)), 'gender' => $forms['gender'] ?? null] : [];
    $add($program + $translated($english, ! $isVerb) + ['also' => array_map('Collective\t', (array) $word->also)]);
    return $names;
};
