<?php
namespace Collective;

/**
 * Forgets everything that has been remembered, as at the beginning of a page, and acts for the person with this screen name.
 * One process does many jobs after each other: none of them may see what was meant for another one, or something old.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Idea::get($post->id);
 *     Db::update('idea', ['title' => 'Tulips'], ['id' => $post->id]);
 *     Job::begin('ben');
 *     [Person::current()->name, Idea::get($post->id)->title]  →  ['ben', 'Tulips']
 *     Job::begin(null);
 *     Person::current()->id  →  0
 */
return function (?string $person): void {
    Config::refresh();
    \Collective_Settings::forget();
    Settings::forget();
    Idea::forget();
    Text::language('');
    Session::impersonate($person);
    Person::current(false);
    gc_collect_cycles();
};
