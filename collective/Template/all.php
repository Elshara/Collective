<?php
namespace Collective;

/**
 * Returns the templates that somebody can use, by name: their own first, then those that others let them use. None comes with the
 * program: whatever has been built can be kept as one.
 *
 *     Person::current(ada()); $template = Template::keep(make('event', ['title' => 'Tea'], ada()), 'Tea time');
 *     [isset(Template::all(ada())["n$template->id"]), isset(Template::all(ben())["n$template->id"])]  →  [true, false]
 *     $template->audience = 'members'; $template->save();
 *     isset(Template::all(ben())["n$template->id"])  →  true
 */
return function (?Person $person = null): array {
    $person ??= Person::current();
    $all = [];
    foreach (Find::kind('template', ['states' => ['public'], 'sort' => 'title'], $person)->ideas(500) as $idea) { $all["n$idea->id"] = Template::of($idea); }
    uasort($all, static fn ($a, $b) => [$a['idea']->person !== $person->id] <=> [$b['idea']->person !== $person->id]);
    return $all;
};
