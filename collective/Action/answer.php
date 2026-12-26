<?php
namespace Collective;

/**
 * Does what a form has asked for, and leads on: to what has been made, or back to where the person came from. Programs and
 * scripts get the outcome as data.
 *
 *     $post = make('post', [], ada()); Person::current(ben()); $_SERVER['HTTP_ACCEPT'] = 'application/json';
 *     $page = Page::find('/do/like');
 *     $answer = Action::answer($page, Actions::get('like'), [$post->id], []);
 *     [$answer['ok'], $answer['done'] === [$post->id], isset($answer['parts']["[data-doings=\"$post->id\"]"]), $answer['renews']]  →  [true, true, true, false]
 *     Action::answer($page, Actions::get('collect'), [$post->id], ['new' => 'Best of', 'as' => 'collection'])['renews']  →  true
 *     Action::answer($page, Actions::get('delete'), [$post->id], [])['ok']  →  false
 *     $page->status  →  403
 */
return function (Page $page, Word $action, array $ids, array $values): mixed {
    $wantsData = $page->wantsData();
    if (! Person::current()->id && Action::begins($action, $action->on === 'kind' ? (string) ($values['kind'] ?? 'post') : ($ids ? Idea::get((int) $ids[0]) : null)) && ($ids || $action->on === 'kind')) { return Action::begin($page, $action, $ids, $values); }
    $outcome = Action::run($action->name, $ids, $values);
    $step = $outcome->done && ! $action->silent ? (int) Db::value('SELECT MAX(id) FROM {history} WHERE person = ? AND idea = ? AND was IS NOT NULL AND happened >= ?', [Person::current()->id, $outcome->done[0], time() - 5]) : 0;
    $given = Page::back((string) ($values['go'] ?? ''), '');
    $first = $outcome->done ? Idea::get($outcome->done[0]) : null;
    $back = $given !== '' && ! $outcome->go ? $given : ($outcome->go ?? Page::back($_SERVER['HTTP_REFERER'] ?? '', ''));
    // What has just been deleted has no page any more
    if ($first && in_array($first->state, ['deleted', 'hidden'], true) && ! Person::current()->may('restore', $first)) { $back = '/'; }
    if ($back === '' || str_starts_with($back, '/do')) { $back = $first && $first->state !== 'deleted' ? $first->url() : '/'; }
    if (! $outcome->isGood() && ! $outcome->done) { $page->status = $outcome->problems ? 422 : (Person::current()->id ? 403 : 401); }
    $ways = Action::ways($outcome);
    if ($wantsData) {
        if ($outcome->isGood() && str_starts_with((string) $outcome->go, '/') && ! $outcome->made) { Page::say($outcome->message, $step ?: null); }
        // Connections between ideas change more than these ideas themselves: the lists in which they are
        return $outcome->toArray() + ['undo' => $step ?: null, 'ways' => $ways, 'go' => $back, 'moves' => (bool) $outcome->go, 'renews' => (bool) $action->links] + Action::parts($outcome);
    }
    if ($outcome->problems) { return Action::ask($page, $action, $ids, $values, $outcome->problems); }
    if (! $outcome->done && $outcome->refused) { throw new Problem($outcome->message, '', $page->status); }
    if (str_starts_with($back, '/')) { Page::say($outcome->message, $step ?: null, ! $outcome->refused, $outcome->made ? [] : $ways); }
    return $page->go($back);
};
