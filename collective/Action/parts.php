<?php
namespace Collective;

/**
 * Returns what a page has to change after an action, so that it need not be loaded again: "parts" are new versions of what
 * is there, "shown" is what has been made, "gone" are things that do not belong there any more.
 *
 *     $post = make('post', [], ada()); Person::current(ada());
 *     Action::parts(Action::run('delete', $post))['gone']  →  [$post->id]
 *     str_contains(Action::parts(Action::run('reply', make('post'), ['text' => 'Yes']))['shown'], '<p>Yes</p>')  →  true
 */
return function (Outcome $outcome): array {
    $answer = ['parts' => [], 'gone' => []];
    $person = Person::current();
    foreach (array_slice($outcome->done, 0, 100) as $id) {
        $thing = Thing::get($id);
        if (! $thing || in_array($thing->state, ['deleted', 'hidden'], true) || ! $person->sees($thing)) { $answer['gone'][] = $id; continue; }
        if (count($outcome->done) > 5) { continue; }
        if ($outcome->action->group === 'react') { $answer['parts']["[data-doings=\"$id\"]"] = (string) ($thing->kind === 'comment' ? Html::raw(preg_match('@<div class="doings".*?</div>\s*$|<div class="doings".*(?=</article>)@s', (string) Thing::comment($thing), $match) ? $match[0] : '') : $thing->doings()); }
        if ($thing->word()->can('inside')) { $answer['parts']["[data-inside=\"$id\"]"] = (string) $thing->inside(Page::back($_SERVER['HTTP_REFERER'] ?? '', '') === $thing->url()); }
        if (in_array($thing->kind, ['person', 'space'], true)) { $answer['parts']["[data-together=\"$id\"]"] = (string) $thing->together(); }
    }
    $answer['parts'] = array_filter($answer['parts'], static fn ($html) => $html !== '');
    if ($outcome->made && $outcome->made->id && in_array($outcome->made->state, ['public', 'waiting'], true) && $person->sees($outcome->made)) { $answer['shown'] = (string) ($outcome->made->kind === 'comment' ? Html::li(Thing::comment($outcome->made)) : ($outcome->made->kind === 'message' ? Html::li(Chat::bubble($outcome->made)) : (in_array($outcome->made->word()->group, ['content', 'moment'], true) ? $outcome->made->card() : ''))); }
    return $answer;
};
