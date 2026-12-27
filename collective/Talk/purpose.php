<?php
namespace Collective;

/**
 * Says what the one line at the bottom of a page is for: below something that people talk about, it answers; in a conversation between
 * people, it sends a message; everywhere else, one talks with the network. Where a page asks something itself, there is no other line.
 *
 *     Person::current(ada()); $post = make('post');
 *     [Talk::purpose(Page::find($post->url())), Talk::purpose(Page::find('/photos')), Talk::purpose(Page::find('/search'))]  →  ['reply', 'build', '']
 *     $post->locked = 1; $post->save();
 *     Talk::purpose(Page::find($post->url()))  →  'build'
 *     Person::current(Person::guest());
 *     Talk::purpose(Page::find($post->url()))  →  ''
 */
return function (?Page $page = null): string {
    $name = (string) $page?->word->name;
    if (! Person::current()->id || $name === 'search' || Wizard::$isAsking && ! in_array($name, ['home', 'say'], true)) { return ''; }
    $idea = $page && $page->status === 200 && ! $page->rest ? $page->idea : null;
    foreach (['chat' => 'write_message', 'idea' => 'reply'] as $on => $action) { if ($name === $on && $idea?->id && Action::fits(Actions::get($action), $idea)) { return $action; } }
    return 'build';
};
