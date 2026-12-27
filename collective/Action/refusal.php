<?php
namespace Collective;

/**
 * Says why somebody cannot do something with an idea: not signed in, not to be seen, closed, not possible, or not allowed.
 *
 *     $post = make('post', [], ben()); $page = make('page', ['title' => 'Our rules'], ben());
 *     Action::refusal(Actions::get('delete'), $post, Person::guest())  →  'Please sign in first.'
 *     Action::refusal(Actions::get('delete'), $post, ada())  →  'You are not allowed to do this.'
 *     Action::refusal(Actions::get('delete'), make('post', ['audience' => 'me'], ben()), ada())  →  'It does not exist any more.'
 *     Action::refusal(Actions::get('vote'), $page, ada())  →  'This is not possible here.'
 */
return function (Word $action, Idea $idea, Person $person, array $values = []): string {
    if (! $person->id) { return t('Please sign in first.'); }
    if (! $person->sees($idea)) { return t('It does not exist any more.'); }
    $fits = $action->can('fits') ? $action->fits($idea, $person, $values) : true;
    if (is_string($fits)) { return $fits; }
    return $person->may($action->name, $idea) ? ($idea->locked ? t('It is closed.') : t('This is not possible here.')) : t('You are not allowed to do this.');
};
