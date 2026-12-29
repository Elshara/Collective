<?php
namespace Collective;

/**
 * Says what has come of an action, and leads on: to what has been made, or back to where the person came from. Programs and scripts get it as data.
 *
 *     Person::current(ada()); $_SERVER['HTTP_ACCEPT'] = 'application/json';
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     $page = Page::find('/do/edit');
 *     $outcome = Action::run('edit', $post, ['title' => 'Green tea'], ada());
 *     Action::respond($page, Actions::get('edit'), $outcome, [])['moves']  →  true
 *
 * One value that has been changed from the menu leads nowhere: whoever has changed it stays where they are.
 *
 *     $answer = Action::respond($page, Actions::get('edit'), $outcome, ['_alone' => 1]);
 *     [$answer['moves'], $answer['message'], array_column($answer['ways'], 'title')]  →  [false, 'Changed.', ['Undo']]
 */
return function (Page $page, Word $action, Outcome $outcome, array $values = []): mixed {
    if (! empty($values['_alone']) && ! $action->leads) { $outcome->go = null; }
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
    if (! $outcome->done && $outcome->refused) { throw new Problem($outcome->message, '', $page->status); }
    if (str_starts_with($back, '/')) { Page::say($outcome->message, ! $outcome->refused, Action::ways($outcome, (bool) $outcome->made)); }
    return $page->go($back);
};
