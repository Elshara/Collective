<?php
namespace Collective;

/**
 * Asks a visitor who has begun something to join, or to sign in. Nothing is stored until then: what has been written
 * travels along with the form, sealed, and is done as soon as the network knows who it is from; see Action/resume.php.
 *
 *     $post = make('post', [], ada()); Person::current(Person::guest()); $page = Page::find('/do/reply');
 *     $html = (string) Action::begin($page, Actions::get('reply'), [$post->id], ['text' => 'I like roses', '_form' => '1']);
 *     [str_contains($html, 'I like roses'), str_contains($html, 'action="/do/sign_up"'), substr_count($html, 'name="begun"'), $page->title]  →  [true, true, 2, 'Nearly done']
 *     $html = (string) Action::begin($page, Actions::get('reply'), [$post->id], ['text' => '', '_form' => '1']);
 *     [str_contains($html, 'action="/do/sign_up"'), $page->status]  →  [false, 422]
 */
return function (Page $page, Word $action, array $ids, array $values): mixed {
    $ideas = Idea::many(array_slice($ids, 0, 100));
    [$read, $problems] = Form::read(Action::fields($action, $ideas, $values), $values);
    if ($problems) { $page->status = 422; }
    // A script sends the form again as a browser does, and the page below appears
    if ($page->wantsData()) { return ['ok' => false, 'begins' => ! $problems, 'problems' => $problems, 'message' => $problems ? t('Please check what is marked.') : '']; }
    if ($problems) { return Action::ask($page, $action, $ids, $values, $problems); }
    $page->frame = 'alone';
    $page->isIndexed = false;
    $page->title = t('Nearly done');
    $page->about = t('Tell us who you are, and it appears under your name.');
    $begun = Secret::seal(json_encode(['action' => $action->name, 'ideas' => array_values($ids), 'values' => array_filter($values, static fn ($value) => $value !== null && $value !== '' && $value !== []), 'time' => time()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    $shown = Action::preview($action, array_values($ideas), $read);
    return Html::join([$shown->isEmpty() ? null : Html::blockquote(['class' => 'card begun prose'], $shown),
        Action::form(Actions::get('sign_up'), [], ['begun' => $begun], [], ['button' => $shown->isEmpty() ? t('Join, and {do}', ['do' => $action->called('do', [], reset($ideas) ?: null)]) : t('Join and post it'), 'more' => Trap::fields()]),
        Html::form(['method' => 'post', 'action' => '/sign-in', 'class' => 'message'], Html::input(['type' => 'hidden', 'name' => 'begun', 'value' => $begun]), Html::span(t('Do you have an account already?'), ['class' => 'grow']), Html::button(t('Sign in'), ['class' => 'small-button']))]);
};
