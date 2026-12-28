<?php
namespace Collective;

/**
 * Returns what a page has to change after an action, so that it need not be loaded again: "parts" are new versions of what
 * is there, "shown" is what has been made, "gone" are ideas that do not belong there any more.
 *
 *     $post = make('post', [], ada()); Person::current(ada());
 *     Action::parts(Action::run('delete', $post))['gone']  →  [$post->id]
 *     str_contains(Action::parts(Action::run('reply', make('post'), ['text' => 'Yes']))['shown'], '<p>Yes</p>')  →  true
 */
return function (Outcome $outcome): array {
    $answer = ['parts' => [], 'gone' => []];
    $person = Person::current();
    foreach (array_slice($outcome->done, 0, 100) as $id) {
        $idea = Idea::get($id);
        if (! $idea || in_array($idea->state, ['deleted', 'hidden'], true) || ! $person->sees($idea)) { $answer['gone'][] = $id; continue; }
        if (count($outcome->done) > 5) { continue; }
        if ($outcome->action->group === 'react') { $answer['parts']["[data-doings=\"$id\"]"] = (string) ($idea->kind === 'comment' ? Html::raw(preg_match('@<div class="doings".*?</div>\s*$|<div class="doings".*(?=</article>)@s', (string) Idea::comment($idea), $match) ? $match[0] : '') : $idea->doings()); }
        if (Button::on($idea)) { $answer['parts']["[data-buttons=\"$id\"]"] = (string) Button::row($idea); }
        if ($idea->word()->can('inside')) { $answer['parts']["[data-inside=\"$id\"]"] = (string) $idea->inside(Page::back($_SERVER['HTTP_REFERER'] ?? '', '') === $idea->url()); }
        if (in_array($idea->kind, ['person', 'space'], true)) { $answer['parts']["[data-together=\"$id\"]"] = (string) $idea->together(); }
    }
    $answer['parts'] = array_filter($answer['parts'] + Button::renewed($outcome), static fn ($html) => $html !== '');
    if ($outcome->made && $outcome->made->id && in_array($outcome->made->state, ['public', 'waiting'], true) && $person->sees($outcome->made)) { $answer['shown'] = (string) ($outcome->made->kind === 'comment' ? Html::li(Idea::comment($outcome->made)) : ($outcome->made->kind === 'message' ? Html::li(Chat::bubble($outcome->made)) : (in_array($outcome->made->word()->group, ['content', 'moment'], true) ? $outcome->made->card() : ''))); }
    return $answer;
};
