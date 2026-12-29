<?php
namespace Collective;

/**
 * Describes one thing that a button can open, by its key: how it is called, its picture, and a few words about it. All of them together are in doors(). null: there is
 * nothing like this, or nothing that the person can see.
 *
 *     $page = make('page', ['title' => 'Our rules'], olivia()); $draft = make('page', ['title' => 'Later', 'state' => 'draft'], olivia());
 *     Person::current(olivia());
 *     array_column(array_map(Button::door(...), ["idea:$page->id", 'kind:post', 'page:search', 'page:me?tab=saved', 'elsewhere']), 'title')  →  ['Our rules', 'Posts', 'Search', 'Saved', 'Another address']
 *     [Button::door("idea:$draft->id")['says'], Button::door('page:sign_up')['says']]  →  ['not published yet', 'only visitors see it']
 *     Person::current(ada());
 *     [Button::door("idea:$draft->id"), Button::door('page:nothing'), Button::door('page:manage'), Button::door('')]  →  [null, null, null, null]
 */
return function (string $key): ?array {
    [$sort, $rest] = explode(':', $key, 2) + ['', ''];
    if ($sort === 'idea') {
        $one = Idea::get((int) $rest);
        if (! $one || ! in_array($one->state, ['public', 'draft'], true) || ! Person::current()->sees($one)) { return null; }
        return ['key' => $key, 'title' => $one->headline(60), 'icon' => (string) $one->word()->icon, 'says' => $one->state === 'draft' ? t('not published yet') : $one->word()->called('One'), 'group' => 'Built here'];
    }
    if ($sort === 'kind') {
        $kind = $rest === 'person' ? Kinds::get('person') : Kind::offered()[$rest] ?? null;
        return $kind ? ['key' => $key, 'title' => $kind->called('Section'), 'icon' => (string) $kind->icon, 'says' => t('all that there are'), 'group' => 'All of one format'] : null;
    }
    if ($sort === 'page' || $sort === 'do') {
        [$name, $query] = explode('?', $rest, 2) + ['', ''];
        $word = $sort === 'page' ? Pages::find($name) : Actions::find($name);
        if (! $word?->door) { return null; }
        if ($query !== '') { return ($part = $word->doors[$query] ?? null) ? ['key' => $key, 'title' => t($part[0]), 'icon' => $part[1], 'says' => t('of whoever presses it'), 'group' => 'Pages of the program', 'isRare' => true] : null; }
        $says = in_array($name, ['sign_up', 'sign_in'], true) ? 'only visitors see it' : (array_intersect(['visitor', 'member'], (array) $word->who) ? (string) $word->about : 'only those see it who may do that');
        return ['key' => $key, 'title' => t((string) ($word->doors[''][0] ?? $word->title)), 'icon' => (string) ($word->icon ?? 'arrow-right'), 'says' => t($says), 'group' => 'Pages of the program', 'isRare' => true];
    }
    return match ($key) {
        'one' => ['key' => 'one', 'title' => t('One idea that exists'), 'icon' => 'link-2', 'says' => t('you say next which one'), 'group' => 'Something else'],
        'own' => ['key' => 'own', 'title' => t('My page'), 'icon' => 'user', 'says' => t('the profile of whoever presses it'), 'group' => 'Something else', 'isRare' => true],
        'elsewhere' => ['key' => 'elsewhere', 'title' => t('Another address'), 'icon' => 'link', 'says' => t('here, or on another website'), 'group' => 'Something else'],
        default => null };
};
