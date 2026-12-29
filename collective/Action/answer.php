<?php
namespace Collective;

/**
 * Does what a form has asked for, and leads on: to what has been made, or back to where the person came from. Programs and
 * scripts get the outcome as data.
 *
 *     $post = make('post', [], ada()); Person::current(ben()); $_SERVER['HTTP_ACCEPT'] = 'application/json';
 *     $page = Page::find('/do/like');
 *     $answer = Action::answer($page, Actions::get('like'), [$post->id], []);
 *     [$answer['ok'], $answer['done'] === [$post->id], isset($answer['parts']["[data-doings=\"$post->id\"]"]), $answer['renews'], $answer['undo']]  →  [true, true, true, false, null]
 *     Action::answer($page, Actions::get('collect'), [$post->id], ['new' => 'Best of', 'as' => 'collection'])['renews']  →  true
 *     Action::answer($page, Actions::get('delete'), [$post->id], [])['ok']  →  false
 *     $page->status  →  403
 *
 * What is new has a page of its own, to which people are led, unless the form says that it appears where the form is.
 *
 *     $answer = Action::answer($page, Actions::get('reply'), [$post->id], ['text' => 'Yes']);
 *     [$answer['moves'], str_contains($answer['go'], '#idea-'), str_contains(Page::said(Page::find('/')), 'action="/do/undo"')]  →  [true, true, true]
 *     $_POST['_shows'] = '1'; $answer = Action::answer($page, Actions::get('reply'), [$post->id], ['text' => 'No']);
 *     [$answer['moves'], str_contains($answer['shown'], '<p>No</p>'), array_column($answer['ways'], 'title')]  →  [false, true, ['Undo']]
 */
return function (Page $page, Word $action, array $ids, array $values, ?Wizard $wizard = null): mixed {
    if (! Person::current()->id && Action::begins($action, $action->on === 'kind' ? (string) ($values['kind'] ?? 'post') : ($ids ? Idea::get((int) $ids[0]) : null)) && ($ids || $action->on === 'kind')) { return Action::begin($page, $action, $ids, $values, $wizard); }
    $outcome = Action::run($action->name, $ids, $values);
    // What is wrong is asked again; what is done is forgotten
    if ($wizard && $outcome->problems) { $wizard->problems = $outcome->problems; return $wizard->respond($page); }
    if ($wizard && $outcome->isGood()) {
        $wizard->end();
        if ($wizard->example) { Example::done($wizard->example['code'], is_string($outcome->result) ? $outcome->result : ($outcome->made?->id ?? true), $outcome); }
    }
    if ($outcome->problems && ! $page->wantsData()) { $page->status = 422; return Action::ask($page, $action, $ids, $values, $outcome->problems); }
    return Action::respond($page, $action, $outcome, $values);
};
