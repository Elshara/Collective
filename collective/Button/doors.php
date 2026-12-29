<?php
namespace Collective;

/**
 * Returns what a button can open: pages and lists that somebody has built, everything of one format, one idea that exists, the pages of the
 * program, and any other address. Each has a key that stays the same when its name or its address changes. Pages and actions of the program
 * are among them if they say so with the fact "door": where they stand among the others. "doors" are parts of a page which can be opened
 * by themselves, such as what one has saved. How each of them is called, and below which heading it stands in a long list, says door().
 *
 *     $page = make('page', ['title' => 'Our rules'], olivia()); Person::current(olivia());
 *     $doors = array_column(Button::doors(), null, 'key');
 *     [$doors["idea:$page->id"]['title'], $doors['kind:post']['title'], $doors['page:search']['title'], $doors['page:me?tab=saved']['title'], array_key_last($doors)]  →  ['Our rules', 'Posts', 'Search', 'Saved', 'elsewhere']
 *     array_diff(['one', 'own', 'page:messages', 'page:sign_up', 'do:invite_friends'], array_keys($doors))  →  []
 *     array_values(array_unique(array_column($doors, 'group')))  →  ['Built here', 'All of one format', 'Something else', 'Pages of the program']
 */
return function (): array {
    $person = Person::current();
    $keys = [];
    foreach (['page', 'view'] as $kind) {
        foreach (Find::kind($kind, ['sort' => 'title', 'states' => ['public', 'draft']], $person)->ideas(60) as $one) {
            if ($kind === 'view' && $one->place && Idea::get($one->place)?->kind === 'page') { continue; } // it is on its page
            $keys[] = "idea:$one->id";
        }
    }
    foreach (array_keys(Kind::offered() + ['person' => 0]) as $name) { $keys[] = "kind:$name"; }
    array_push($keys, 'one', 'own');
    $words = array_filter([...array_map(static fn ($page) => ['page', $page], array_values(Pages::all())), ...array_map(static fn ($action) => ['do', $action], array_values(Actions::all()))], static fn ($one) => $one[1]->door);
    usort($words, static fn ($a, $b) => $a[1]->door <=> $b[1]->door);
    foreach ($words as [$sort, $word]) {
        $keys[] = "$sort:$word->name";
        foreach (array_keys((array) $word->doors) as $query) { if ($query !== '') { $keys[] = "$sort:$word->name?$query"; } }
    }
    $keys[] = 'elsewhere';
    return array_values(array_filter(array_map(Button::door(...), $keys)));
};
