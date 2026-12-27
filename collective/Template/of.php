<?php
namespace Collective;

/**
 * Returns the template that is kept in an idea.
 *
 *     Person::current(ada()); $template = Template::of(Template::keep(make('event', ['title' => 'Tea', 'text' => 'x', 'tags' => ['tea']], ada()), 'Tea time'));
 *     [$template['title'], $template['kind']->name, isset($template['parts']['tags'], $template['parts']['text'])]  →  ['Tea time', 'event', true]
 *     Template::of(make('template', ['title' => 'Old one', 'text' => '<p>Dear …</p>'], ada()))['kind']->name  →  'article'
 */
return function (Idea $idea): array {
    return ['name' => "n$idea->id", 'title' => $idea->title, 'icon' => $idea->icon ?: 'layout-template', 'kind' => Kinds::find((string) $idea->_begins) ?? Kinds::get('article'), 'parts' => (array) $idea->_parts + ($idea->text === '' ? [] : ['text' => $idea->text]),
        'inside' => (array) $idea->_inside, 'asks' => (array) $idea->_asks, 'idea' => $idea];
};
