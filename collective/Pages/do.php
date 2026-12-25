<?php
namespace Collective;

return ['title' => 'Do something', 'open' => true, 'show' => static function (Page $page): mixed {
    $page->isIndexed = false;
    $sent = Input::all();
    $name = strtr((string) ($page->rest[0] ?? Input::text('action')), '-', '_');
    $ids = Action::things($sent);
    $isPart = ! empty($page->query['part']);
    if ($isPart) { $page->frame = 'bare'; }
    if ($name === '') { return Action::menu($page, $ids); }
    $action = Actions::find($name);
    if (! $action) { throw new Problem(t('This action does not exist.'), '', 404); }
    $values = array_diff_key($sent, array_flip(['about', 'view', 'all', 'from', 'part', 'action']));
    return $_SERVER['REQUEST_METHOD'] === 'POST' ? Action::answer($page, $action, $ids, $values) : Action::ask($page, $action, $ids, $values);
}];
