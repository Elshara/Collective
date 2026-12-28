<?php
namespace Collective;

/**
 * Asks a visitor who has begun something who they are. What they have said waits under a code, and is done as soon as the network
 * knows who it is from; see Action/resume.php.
 *
 *     welcomes('post', 'reply');
 *     $post = make('post', [], ada()); Person::current(Person::guest()); $page = Page::find('/do/reply');
 *     Action::begin($page, Actions::get('reply'), [$post->id], ['text' => 'I like roses', '_form' => '1']);
 *     str_starts_with($page->goes, '/do/sign_up?begun=')  →  true
 *     parse_str((string) parse_url($page->goes, PHP_URL_QUERY), $query);
 *     Action::begun($query['begun'])['values']['text']  →  'I like roses'
 *     $page = Page::find('/do/reply');
 *     $html = (string) Action::begin($page, Actions::get('reply'), [$post->id], ['text' => '', '_form' => '1']);
 *     [str_contains($html, 'action="/do/reply"'), $page->status, $page->goes]  →  [true, 422, '']
 */
return function (Page $page, Word $action, array $ids, array $values, ?Wizard $wizard = null): mixed {
    $ideas = Idea::many(array_slice($ids, 0, 100));
    $fields = Action::fields($action, $ideas, $values);
    [, $problems] = Form::read($fields, $values);
    $wizard ??= Wizard::of($action, $ideas, array_intersect_key($values, array_flip((array) $action->takes)));
    $wizard->sent += array_diff_key($values, ['_form' => 0, '_shows' => 0, 'walk' => 0] + $wizard->given);
    if ($problems) { $wizard->problems = $problems; return $wizard->respond($page); }
    return Wizard::of(Actions::get('sign_up'), [], ['begun' => $wizard->keep()->code])->respond($page);
};
