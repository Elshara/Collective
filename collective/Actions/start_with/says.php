<?php
namespace Collective;

/**
 * What is the first page already can stop being that, or be it for others.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); Person::current(olivia());
 *     Actions::get('start_with')->says($page, [])  →  'Show it first'
 *     Setting::set('start', $page->url());
 *     Actions::get('start_with')->says($page, [])  →  'Who sees it first'
 */
return static function (Idea $idea, array $values): string {
    $first = Home::first(Person::current());
    return $first instanceof Idea && $first->id === $idea->id ? t('Who sees it first') : t('Show it first');
};
