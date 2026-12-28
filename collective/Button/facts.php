<?php
namespace Collective;

/**
 * Returns the facts of the action that a button is when it does something of its own, or null if it only leads somewhere. What it
 * remembers is a connection of its own between whoever has pressed it and the idea; what it changes is a value of the idea.
 *
 *     [Button::facts(['idea' => 7, 'title' => 'Our rules', 'does' => 'open']), Button::facts(['idea' => 7, 'title' => 'Tried', 'does' => 'keep', 'kinds' => ['post']])['relation']]  →  [null, 'n7']
 *     $button = make('action', ['title' => 'I have tried it', 'does' => 'keep', 'after' => 'Tried', 'kinds' => ['post']], olivia());
 *     $post = make('post', ['title' => 'Apple pie'], ada());
 *     [Action::run("n$button->id", $post, [], ben())->message, Link::exists(ben()->id, "n$button->id", $post->id)]  →  ['Tried.', true]
 *     [Action::run("n$button->id", $post, [], ben())->message, Link::exists(ben()->id, "n$button->id", $post->id)]  →  ['Taken back.', false]
 *
 * A value is changed by those who may change the idea anyway, or by everybody if the button lends them this right.
 *
 *     make('kind', ['name' => 'thing', 'title' => 'Thing', 'plural' => 'Things', 'fields' => [['name' => 'stage', 'type' => 'choice', 'title' => 'Stage', 'options' => ['new' => 'New', 'sold' => 'Sold']]]], olivia());
 *     $button = make('action', ['title' => 'Sold', 'does' => 'set', 'sets' => 'stage', 'value' => 'sold', 'kinds' => ['thing']], olivia()); $thing = make('thing', [], ada());
 *     [Action::run("n$button->id", $thing, [], ben())->isGood(), Action::run("n$button->id", $thing, [], ada())->isGood(), $thing->refresh()->stage]  →  [false, true, 'sold']
 *     [Action::run("n$button->id", $thing, [], ada())->isGood(), $thing->refresh()->stage]  →  [true, null]
 *     $button->lends = true; $button->save();
 *     Action::run("n$button->id", $thing, [], ben())->isGood()  →  true
 */
return function (array $own): ?array {
    $does = $own['does'] ?? '';
    if (! in_array($does, ['keep', 'set'], true)) { return null; }
    $after = trim((string) ($own['after'] ?? ''));
    $facts = array_filter(['title' => (string) $own['title'], 'about' => Text::plain((string) ($own['about'] ?? '')), 'back' => $after, 'after' => $after], static fn ($one) => $one !== '')
        + ['said' => 'Noted', 'undone' => 'Taken back', 'icon' => ($own['icon'] ?? '') ?: ($does === 'keep' ? 'check' : 'circle-check'), 'idea' => (int) $own['idea'], 'person' => (int) ($own['person'] ?? 0), 'place' => (int) ($own['place'] ?? 0),
            'kinds' => (array) ($own['kinds'] ?? []) ?: ['page'], 'where' => (array) ($own['where'] ?? []), 'states' => ['public', 'away'], 'group' => 'react', 'order' => 20, 'quick' => true, 'limit' => [300, 600]];
    if ($does === 'keep') { return $facts + ['relation' => "n$facts[idea]", 'who' => ['member'], 'begins' => $facts['title']]; }
    // What is ticked off is ticked; everything else becomes what has been said, and pressing it again takes that away
    [$name, $value] = [(string) ($own['sets'] ?? ''), $own['value'] ?? null];
    $isIt = static function (Idea $idea) use ($name, $value): bool { $is = $idea->$name; return $value === null || $value === true ? (bool) $is : (string) (is_scalar($is) ? $is : '') === (string) $value; };
    return $facts + (empty($own['lends']) ? ['as' => 'edit'] : ['who' => ['member']]) + ['isPrivate' => false, 'renews' => true, 'switch' => $isIt, 'do' => static function (Idea $idea, array $values, Person $person) use ($name, $value, $isIt): void {
        $field = Button::changes([$idea->kind])[$name] ?? throw new Problem(t('What this button changes does not exist any more.'));
        $isOn = match ($values['state'] ?? '') { 'on' => true, 'off' => false, default => ! $isIt($idea) };
        if ($isOn === $isIt($idea)) { return; }
        $idea->set([$name => $isOn ? ($field->type()->is('done') ? time() : ($value ?? true)) : ($field->type()->is('choice') ? $field->default : null)]);
    }];
};
