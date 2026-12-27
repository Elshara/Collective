<?php
namespace Collective;

/**
 * Moves everything that belongs to one idea to another one: answers, reactions, followers, members, contents. The first
 * one is then in the bin and leads to the other.
 *
 *     $a = make('space', ['title' => 'A', 'contents' => 'insiders'], ada()); $b = make('space', ['title' => 'B'], ada());
 *     $post = make('post', ['place' => $b->id], ada()); $answer = make('comment', ['parent' => $post->id]); Link::add(ben()->id, 'member', $b->id);
 *     Idea::absorb($a, $b);
 *     $post = Idea::get($post->id);
 *     [$post->place === $a->id, $post->audience, Idea::get($answer->id)->audience, Link::exists(ben()->id, 'member', $a->id)]  →  [true, 'place', 'place', true]
 */
return function (Idea $into, Idea $other, bool $withText = false): void {
    if ($withText) { $into->set(['text' => $into->text . $other->text]); }
    if ($other->tags) { $into->tags = array_values(array_unique(array_merge((array) $into->tags, (array) $other->tags))); }
    foreach (Field::all($into->kind) as $name => $field) {
        if ($field->type()->is('files') && $field->many && $other->$name) { $into->$name = array_merge((array) $into->$name, (array) $other->$name); }
        elseif (! $field->column && $into->$name === null && $other->$name !== null) { $into->$name = $other->$name; }
    }
    $into->save();
    $order = [...$into->held(), ...$other->held()];
    if (Step::$open) {
        // The way back for everything that was in it or said about it, and for its connections
        foreach (Idea::many(Db::column('SELECT id FROM {idea} WHERE parent = ? OR place = ? AND parent = 0 LIMIT ' . (Step::MOST + 1), [$other->id, $other->id])) as $one) { Step::changes($one); }
        foreach (Db::all('SELECT source, relation, target FROM {link} WHERE source = ? OR target = ? LIMIT ' . (Step::MOST + 1), [$other->id, $other->id]) as $link) {
            [$source, $target] = [(int) $link['source'], (int) $link['target']];
            Step::connects($source, $link['relation'], $target);
            Step::connects($source === $other->id ? $into->id : $source, $link['relation'], $target === $other->id ? $into->id : $target);
        }
    }
    Db::transaction(static function () use ($into, $other) {
        foreach (['parent', 'root', 'place'] as $column) { Db::exec("UPDATE {idea} SET $column = ? WHERE $column = ?", [$into->id, $other->id]); }
        // A connection that both have stays only once
        foreach (['source' => 'target', 'target' => 'source'] as $end => $far) {
            Db::exec("DELETE FROM {link} WHERE $end = ? AND id IN (SELECT id FROM (SELECT a.id FROM {link} a JOIN {link} b ON a.$far = b.$far AND a.relation = b.relation WHERE a.$end = ? AND b.$end = ?) doubles)", [$other->id, $other->id, $into->id]);
            Db::exec("UPDATE {link} SET $end = ? WHERE $end = ?", [$into->id, $other->id]);
        }
        Db::exec('DELETE FROM {link} WHERE source = target');
    });
    // Everything else may have changed
    Idea::forget();
    Idea::known($into->id, $into);
    Idea::known($other->id, $other);
    Person::forgetRoles();
    $into->spread();
    $into->order($order);
    $other->state = 'deleted';
    $other->deleted = time();
    $other->moved = $into->id;
    $other->save();
};
