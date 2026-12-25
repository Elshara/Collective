<?php
namespace Collective;

/**
 * Moves everything that belongs to one thing to another one: answers, reactions, followers, members, contents. The first
 * one is then in the bin and leads to the other.
 *
 *     $a = make('space', ['title' => 'A'], ada()); $b = make('space', ['title' => 'B'], ada());
 *     $post = make('post', ['place' => $b->id], ada()); Link::add(ben()->id, 'member', $b->id);
 *     Thing::absorb($a, $b);
 *     [Thing::get($post->id)->place === $a->id, Link::exists(ben()->id, 'member', $a->id)]  →  [true, true]
 */
return function (Thing $into, Thing $other, bool $withText = false): void {
    if ($withText) { $into->set(['text' => $into->text . $other->text]); }
    if ($other->tags) { $into->tags = array_values(array_unique(array_merge((array) $into->tags, (array) $other->tags))); }
    foreach (Field::all($into->kind) as $name => $field) {
        if ($field->type()->is('files') && $field->many && $other->$name) { $into->$name = array_merge((array) $into->$name, (array) $other->$name); }
        elseif (! $field->column && $into->$name === null && $other->$name !== null) { $into->$name = $other->$name; }
    }
    $into->save();
    Db::transaction(static function () use ($into, $other) {
        Db::exec('UPDATE {thing} SET root = ?, place = ?, audience = ?, circle = ? WHERE root = ?', [$into->id, $into->place, $into->audience, $into->circle, $other->id]);
        Db::exec('UPDATE {thing} SET parent = ? WHERE parent = ?', [$into->id, $other->id]);
        Db::exec('UPDATE {thing} SET place = ? WHERE place = ?', [$into->id, $other->id]);
        // A connection that both have stays only once
        foreach (['source' => 'target', 'target' => 'source'] as $end => $far) {
            Db::exec("DELETE FROM {link} WHERE $end = ? AND id IN (SELECT id FROM (SELECT a.id FROM {link} a JOIN {link} b ON a.$far = b.$far AND a.relation = b.relation WHERE a.$end = ? AND b.$end = ?) doubles)", [$other->id, $other->id, $into->id]);
            Db::exec("UPDATE {link} SET $end = ? WHERE $end = ?", [$into->id, $other->id]);
        }
        Db::exec('DELETE FROM {link} WHERE source = target');
    });
    $other->state = 'deleted';
    $other->deleted = time();
    $other->moved = $into->id;
    $other->save();
    $known = $into; // everything else may have changed
    Thing::forget();
    Thing::known($known->id, $known);
    Thing::known($other->id, $other);
    Person::forgetRoles();
};
