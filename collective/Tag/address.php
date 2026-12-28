<?php
namespace Collective;

/**
 * Returns the address of everything with a tag, or nothing if a visitor would find nothing there. What everyone can see has only tags
 * that everyone can open.
 *
 *     Setting::set('privacy', 'chosen');
 *     $post = make('post', ['tags' => ['winter garden'], 'audience' => 'everyone'], ada());
 *     Person::current(Person::guest());
 *     [Tag::address('Winter garden'), Tag::address('bees'), Tag::address('bees', $post)]  →  ['/tag/Winter%20garden', null, '/tag/bees']
 *     Person::current(ben());
 *     Tag::address('bees')  →  '/tag/bees'
 */
return function (string $name, ?Idea $idea = null): ?string {
    $isOpen = Person::current()->id || $idea && $idea->kind !== 'person' && $idea->audience === 'everyone' || Setting::get('privacy') === 'everyone' || Idea::called('tag', mb_strtolower($name))?->isOpen();
    return $isOpen ? '/tag/' . rawurlencode($name) : null;
};
