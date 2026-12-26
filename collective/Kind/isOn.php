<?php
namespace Collective;

/**
 * Returns whether a kind of content is switched on. What is made for something else, such as the steps of a project, is on
 * only together with it.
 *
 *     [Kind::isOn(Kinds::get('photo')), Kind::isOn(Kinds::get('job')), Kind::isOn(Kinds::get('comment'))]  →  [true, false, false]
 *     [Kind::isOn(Kinds::get('step')), Kind::isOn(Kinds::get('lesson'))]  →  [true, false]
 *     Setting::set('kinds', ['course' => true, 'project' => false]);
 *     [Kind::isOn(Kinds::get('step')), Kind::isOn(Kinds::get('lesson'))]  →  [false, true]
 */
return function (Word $kind): bool {
    if (! in_array($kind->group, ['content', 'moment'], true) || ! (((array) Setting::get('kinds', []))[$kind->name] ?? $kind->on)) { return false; }
    return ! $kind->places || (bool) array_filter((array) $kind->places, static fn ($name) => Kinds::exists($name) && Kind::isOn(Kinds::get($name)));
};
