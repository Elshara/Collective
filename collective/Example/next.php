<?php
namespace Collective;

/**
 * Returns the step with which somebody goes on: the first one that can be done and is not done, or null if everything is.
 *
 *     Kind::blank(); Person::current(olivia());
 *     Example::next(Examples::get('forum'))['code']  →  'forum.topic'
 *     Action::run('build_example', null, ['example' => 'about', 'sees' => 'everyone'], olivia());
 *     Example::next(Examples::get('about'))  →  null
 */
return function (Word $example, ?Person $person = null): ?array {
    foreach (Example::steps($example, $person) as $step) { if (in_array($step['state'], ['open', 'begun'], true)) { return $step; } }
    return null;
};
