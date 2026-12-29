<?php
namespace Collective;

/**
 * Returns what a button can open: pages and lists that somebody has built, everything of one format, one idea that exists, the pages of the
 * program, and any other address. Each has a key that stays the same when its name or its address changes. Pages and actions of the program
 * are among them if they say so with the fact "door": where they stand among the others. "doors" are parts of a page which can be opened
 * by themselves, such as what one has saved.
 *
 *     $page = make('page', ['title' => 'Our rules'], olivia()); Person::current(olivia());
 *     $doors = array_column(Button::doors(), null, 'key');
 *     [$doors["idea:$page->id"]['title'], $doors['kind:post']['title'], $doors['page:search']['title'], $doors['page:me?tab=saved']['title'], array_key_last($doors)]  →  ['Our rules', 'Posts', 'Search', 'Saved', 'elsewhere']
 *     array_diff(['one', 'own', 'page:messages', 'page:sign_up', 'do:invite_friends'], array_keys($doors))  →  []
 */
return function (): array {
    $person = Person::current();
    $doors = [];
    foreach (['page', 'view'] as $kind) {
        foreach (Find::kind($kind, ['sort' => 'title', 'states' => ['public', 'draft']], $person)->ideas(60) as $one) {
            if ($kind === 'view' && $one->place && Idea::get($one->place)?->kind === 'page') { continue; } // it is on its page
            $doors[] = ['key' => "idea:$one->id", 'title' => $one->headline(60), 'icon' => (string) $one->word()->icon, 'says' => $one->state === 'draft' ? t('not published yet') : $one->word()->called('One')];
        }
    }
    foreach (Kind::offered() + ['person' => Kinds::get('person')] as $name => $kind) { $doors[] = ['key' => "kind:$name", 'title' => $kind->called('Section'), 'icon' => (string) $kind->icon, 'says' => t('all that there are')]; }
    $doors[] = ['key' => 'one', 'title' => t('One idea that exists'), 'icon' => 'link-2', 'says' => t('you say next which one')];
    $doors[] = ['key' => 'own', 'title' => t('My page'), 'icon' => 'user', 'says' => t('the profile of whoever presses it'), 'isRare' => true];
    $words = array_filter([...array_map(static fn ($page) => ['page', $page], array_values(Pages::all())), ...array_map(static fn ($action) => ['do', $action], array_values(Actions::all()))], static fn ($one) => $one[1]->door);
    usort($words, static fn ($a, $b) => $a[1]->door <=> $b[1]->door);
    foreach ($words as [$sort, $word]) {
        $says = array_intersect(['visitor', 'member'], (array) $word->who) ? (string) $word->about : 'only those see it who may do that';
        $doors[] = ['key' => "$sort:$word->name", 'title' => t((string) ($word->doors[''][0] ?? $word->title)), 'icon' => (string) ($word->icon ?? 'arrow-right'), 'says' => in_array($word->name, ['sign_up', 'sign_in'], true) ? t('only visitors see it') : t($says), 'isRare' => true];
        foreach ((array) $word->doors as $query => [$title, $icon]) { if ($query !== '') { $doors[] = ['key' => "$sort:$word->name?$query", 'title' => t($title), 'icon' => $icon, 'says' => t('of whoever presses it'), 'isRare' => true]; } }
    }
    $doors[] = ['key' => 'elsewhere', 'title' => t('Another address'), 'icon' => 'link', 'says' => t('here, or on another website')];
    return $doors;
};
