<?php
namespace Collective;

return ['title' => 'Do something', 'open' => true, 'show' => static function (Page $page): mixed {
    $page->isIndexed = false;
    Input::whole();
    $sent = Input::all();
    $name = strtr((string) ($page->rest[0] ?? Input::text('action')), '-', '_');
    $ids = Action::ideas($sent);
    $isPart = ! empty($page->query['part']);
    if ($isPart) { $page->frame = 'bare'; }
    if ($name === '') { return Action::menu($page, $ids); }
    $action = Actions::find($name);
    if (! $action) { throw new Problem(t('This action does not exist.'), '', 404); }
    // Some actions have a page of their own where people choose
    if ($action->page && $_SERVER['REQUEST_METHOD'] !== 'POST') { return $page->go($action->page . '?' . http_build_query(array_diff_key($sent, ['action' => 0, 'go' => 0]))); }
    // A few words are for the page itself; everything else is for the action
    $values = array_diff_key($sent, array_flip(array_merge(array_diff(['about', 'all'], (array) $action->takes), array_diff(['part', 'action'], array_keys($_POST)))));
    return $_SERVER['REQUEST_METHOD'] === 'POST' ? Action::answer($page, $action, $ids, $values) : Action::ask($page, $action, $ids, $values);
}];
