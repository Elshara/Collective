<?php
namespace Collective;

/**
 * Keeps what somebody has built as a template, for themselves at first: all of its parts, or only one. What is left open is
 * asked anew each time.
 *
 *     Person::current(ada()); $tea = make('event', ['title' => 'Weekly tea', 'time' => ['from' => 1893456000], 'text' => '<p>Bring a cup</p>', 'tags' => ['tea']], ada());
 *     $template = Template::keep($tea, 'Tea', ['time']);
 *     [$template->kind, $template->audience, $template->text, isset($template->_parts['tags']), isset($template->_parts['time']), $template->_asks]  →  ['template', 'me', '<p>Bring a cup</p>', true, false, ['time']]
 *     array_keys(Template::keep($tea, 'Our tags', [], 'tags')->_parts)  →  ['tags']
 *     Template::keep(make('post', ['title' => ''], ada()), '')  →  throws
 */
return function (Idea $idea, string $title, array $asks = [], string $only = ''): Idea {
    $title = trim($title);
    if ($title === '') { throw new Problem(t('What shall it be called?'), 'title'); }
    $parts = [];
    foreach (Template::parts($idea) as $name => $field) { if ($only === '' ? ! in_array($name, $asks, true) : $name === $only) { $parts[$name] = $idea->$name; } }
    $template = Idea::make('template', ['title' => $title, 'audience' => 'me', 'icon' => (string) $idea->word()->icon], Person::current());
    // Its text can be changed like every other text, and be used in the editor
    $template->text = (string) ($parts['text'] ?? '');
    $template->_begins = $idea->kind;
    $template->_parts = array_diff_key($parts, ['text' => 0]);
    $template->_asks = array_values($only === '' ? $asks : []);
    // What can only be in it, such as the steps of a project, comes along
    $template->_inside = $only !== '' ? [] : array_values(array_map(static fn ($one) => ['kind' => $one->kind, 'title' => $one->title, 'text' => $one->text], array_filter(Idea::many($idea->held()), static fn ($one) => $one->word()->places && $one->place === $idea->id && Person::current()->sees($one))));
    $template->save();
    return $template;
};
