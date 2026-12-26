<?php
namespace Collective;

/**
 * Returns how something is called, in the form that a sentence needs. If the form begins with a capital letter, so does
 * the answer. The forms are the files in Names/.
 *
 *     $photo = Kinds::get('photo');
 *     [Name::of($photo), Name::of($photo, 'Many'), Name::of($photo, 'New'), Name::of($photo, 'a')]  →  ['photo', 'Photos', 'New photo', 'a photo']
 *     [Name::of($photo, 'count', ['n' => 1]), Name::of($photo, 'count', ['n' => 1200])]  →  ['1 photo', '1,200 photos']
 *     [Name::of($photo, 'of', ['name' => 'Ada']), Name::of($photo, 'list'), Name::of($photo, 'own_list')]  →  ['Ada’s photos', 'list of photos', 'photo list']
 *     $share = Actions::get('share');
 *     [Name::of($share, 'Do'), Name::of($share, 'doing'), Name::of($share, 'when'), Name::of($share, 'count', ['n' => 3])]  →  ['Share', 'sharing', 'when somebody shares it', '3 shares']
 *     [Name::of(Actions::get('reply'), 'Do'), Name::of(Actions::get('reply'), 'count', ['n' => 2], make('question'))]  →  ['Comment', '2 answers']
 *     Setting::set('names', ['Kinds/photo' => ['en' => ['one' => 'gallery']]]);
 *     [Name::of($photo, 'many'), Name::of($photo, 'New'), Name::of($photo, 'List')]  →  ['galleries', 'New gallery', 'List of galleries']
 */
return function (Word $word, string $form = 'one', array $values = [], ?Idea $about = null): string {
    $wanted = lcfirst($form);
    $names = Name::given($word, Space::around($about ?? Page::current()?->idea), $about?->word());
    $text = Name::derive($wanted, $names);
    if ($wanted === 'count') {
        $n = (int) ($values['n'] ?? 0);
        $forms = $names['forms'] ?? [Name::derive('one', $names), Name::derive('many', $names)];
        $values['form'] = $forms[Text::form($n)] ?? end($forms);
    }
    if ($values) { $text = strtr($text, array_combine(array_map(static fn ($name) => '{' . $name . '}', array_keys($values)), array_map(static fn ($value) => is_int($value) ? Text::number($value) : (string) $value, $values))); }
    return $form === $wanted ? $text : mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
};
