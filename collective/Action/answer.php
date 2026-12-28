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
    if ($wizard && $outcome->isGood()) { $wizard->end(); }
    $given = Page::back((string) ($values['go'] ?? ''), '');
    $first = $outcome->done ? Idea::get($outcome->done[0]) : null;
    $back = $given !== '' && ! $outcome->go ? $given : ($outcome->go ?? Page::back($_SERVER['HTTP_REFERER'] ?? '', ''));
    // What has just been deleted has no page any more
    if ($first && in_array($first->state, ['deleted', 'hidden'], true) && ! Person::current()->may('restore', $first)) { $back = '/'; }
    // A form that has been sent is not shown again. Where each value counts at once, it is a page like others
    $of = ! $outcome->go && preg_match('~^/do/(\w+)~', $back, $match) ? Actions::find($match[1]) : null;
    if ($back === '' || ! $outcome->go && str_starts_with($back, '/do') && ! $of?->keeps && ! $of?->can('keeps')) { $back = $first && $first->state !== 'deleted' ? $first->url() : '/'; }
    if (! $outcome->isGood() && ! $outcome->done) { $page->status = $outcome->problems ? 422 : (Person::current()->id ? 403 : 401); }
    if ($page->wantsData()) {
        $parts = Action::parts($outcome);
        $isShown = ! empty($_POST['_shows']) && ($parts['shown'] ?? '') !== '';
        // Questions come in the place in which something has been sent; for everything else there is a page
        $opens = $outcome->isGood() && ! $isShown && str_starts_with((string) $outcome->go, '/do/') ? $back : null;
        $moves = $outcome->go && ! $isShown && ! $opens;
        $ways = Action::ways($outcome, $outcome->made && ($isShown || $moves));
        if ($moves && $outcome->isGood() && str_starts_with($back, '/')) { Page::say($outcome->message, true, $ways); }
        return $outcome->toArray() + ['undo' => $outcome->step, 'ways' => $ways, 'go' => $back, 'moves' => $moves, 'opens' => $opens, 'renews' => (bool) $action->renews] + $parts;
    }
    if ($outcome->problems) { return Action::ask($page, $action, $ids, $values, $outcome->problems); }
    if (! $outcome->done && $outcome->refused) { throw new Problem($outcome->message, '', $page->status); }
    if (str_starts_with($back, '/')) { Page::say($outcome->message, ! $outcome->refused, Action::ways($outcome, (bool) $outcome->made)); }
    return $page->go($back);
};
