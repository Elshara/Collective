<?php
namespace Collective;

/**
 * Returns how many people have pressed the buttons that remember it, by the name of the button. A list asks for all of its ideas at once
 * (see Idea/warm.php), so that this is one question and not one for each.
 *
 *     $button = make('action', ['title' => 'Tried', 'does' => 'keep', 'kinds' => ['post']], olivia()); $post = make('post', [], ada());
 *     Action::run("n$button->id", $post, [], ben()); Action::run("n$button->id", $post, [], cora());
 *     [Button::counts($post->id), Button::counts(make('post')->id)]  →  [["n$button->id" => 2], []]
 */
return function (int $idea, array $others = []): array {
    if (! isset(Button::$counts[$idea])) {
        $names = array_map(static fn ($own) => "n$own[idea]", array_filter(array_values(Idea::words('action')), static fn ($own) => ($own['does'] ?? '') === 'keep'));
        $ids = array_values(array_unique([$idea, ...$others]));
        foreach ($ids as $id) { Button::$counts[$id] = []; }
        foreach ($names ? Db::all('SELECT target, relation, COUNT(*) AS n FROM {link} WHERE target IN (' . Db::marks($ids) . ') AND relation IN (' . Db::marks($names) . ') GROUP BY target, relation', [...$ids, ...$names]) : [] as $row) { Button::$counts[(int) $row['target']][$row['relation']] = (int) $row['n']; }
    }
    return Button::$counts[$idea];
};
