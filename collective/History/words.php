<?php
namespace Collective;

/**
 * Puts a value that somebody has changed into words. What cannot be seen by whoever reads this is not named.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); $secret = make('folder', ['title' => 'Plans', 'audience' => 'me'], ada());
 *     [History::words($post, 'state', 'hidden'), History::words($post, 'tags', ['a', 'b']), History::words($post, 'text', '<p>Hello <b>you</b></p>'), History::words($post, 'text', '')]  →  ['Hidden', 'a, b', 'Hello you', '–']
 *     [History::words($post, 'kind', 'photo'), History::words($post, 'person', ada()->id), History::words($post, 'audience', 'friends')]  →  ['Photo', 'Ada', 'My friends']
 *     Person::current(ben()); $his = History::words($post, 'place', $secret->id); Person::current(ada());
 *     [$his, History::words($post, 'place', $secret->id), History::words($post, 'place', 0)]  →  ['something else', 'Plans', '–']
 */
return function (Idea $idea, string $name, mixed $value, int $length = 400): string {
    if (in_array($value, [null, '', [], 0, '0'], true)) { return '–'; }
    $field = Field::all($idea->kind)[$name] ?? null;
    if (in_array($name, ['person', 'place'], true) || $field?->type()->is('idea')) {
        $ideas = Idea::many((array) $value);
        $seen = array_filter($ideas, static fn ($one) => Person::current()->sees($one));
        return implode(', ', [...array_map(static fn ($one) => $one->headline(80), $seen), ...(count($seen) < count((array) $value) ? [t('something else')] : [])]);
    }
    if ($name === 'state') { return View::nameOf('state', (string) $value); }
    if ($name === 'kind') { return (string) (Kinds::find((string) $value)?->called('One') ?? $value); }
    if ($name === 'role') { return t((string) (Roles::find((string) $value)?->one ?? Roles::find((string) $value)?->title ?? $value)); }
    if (in_array($name, ['published', 'until'], true)) { return Time::date((int) $value); }
    $text = $field ? $field->text($value) : (is_scalar($value) ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return \Collective_Text::excerpt($text, $length);
};
