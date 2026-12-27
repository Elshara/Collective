<?php
namespace Collective;

/**
 * Returns the ideas with which somebody may do something now, or says why not. Guests may begin what they finish after joining.
 *
 *     $photo = make('photo', [], ada()); Person::current(ada());
 *     array_keys(Action::allow(Actions::get('delete'), [$photo->id])) === [$photo->id]  →  true
 *     Action::allow(Actions::get('hide'), [$photo->id])  →  throws
 *     Action::allow(Actions::get('publish'), [], ['kind' => 'post'])  →  []
 *     Action::allow(Actions::get('publish'), [], ['kind' => 'nothing'])  →  throws
 */
return function (Word $action, array $ids, array $values = []): array {
    $person = Person::current();
    $refuse = static fn (string $why, int $status = 403) => $person->id ? new Problem($why, '', $status) : new Problem(t('Please sign in first.'), '', 401);
    if ($action->on === 'nothing') {
        if (! $person->may($action->name)) { throw $refuse(t('You are not allowed to do this.')); }
        return [];
    }
    if ($action->on === 'kind') {
        $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : 'post');
        // What this network does not have can only be posted by those who may take it from the shelf
        if ($kind && in_array($kind->group, ['content', 'moment'], true) && ! Kind::isOn($kind) && ! ($person->may('switch_kind') && isset(Kind::library()[$kind->name]))) { $kind = null; }
        if (! $kind || ! $person->may($action->name, Idea::make($kind->name, ['place' => (int) ($values['place'] ?? 0)], $person)) && ! Action::begins($action, $kind->name, $person)) { throw $refuse(t('You are not allowed to post this.')); }
        return [];
    }
    $ideas = array_filter(Idea::many(array_slice($ids, 0, 100)), static fn ($idea) => Action::fits($action, $idea, $person, $values) || Action::begins($action, $idea, $person));
    if (! $ideas) { throw $refuse($ids ? (count($ids) > 1 ? t('This cannot be done with what you have marked.') : t('You are not allowed to do this.')) : t('Please choose something first.'), $ids ? 403 : 422); }
    return $ideas;
};
