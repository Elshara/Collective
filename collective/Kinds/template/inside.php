<?php
namespace Collective;

/**
 * Shows what a template brings along and what it asks for, with a button that begins with it.
 *
 *     Person::current(ada()); $template = Template::keep(make('event', ['title' => 'Tea', 'tags' => ['tea'], 'time' => ['from' => 1893456000]], ada()), 'Tea time', ['time']);
 *     $html = (string) Kinds::get('template')->inside($template, true);
 *     [str_contains($html, 'Begin with it'), str_contains($html, 'When?'), str_contains($html, 'tea')]  →  [true, true, true]
 */
return function (Idea $template, bool $isWhole = false): Html {
    $of = Template::of($template);
    $fields = Field::all($of['kind']->name);
    $rows = [];
    foreach (array_diff_key($of['parts'], ['text' => 0]) as $name => $value) { if (isset($fields[$name])) { $rows[] = Html::li(Html::span(t((string) $fields[$name]->title), ['class' => 'part-name']), Html::div($fields[$name]->show($value, $template), ['class' => 'part-value'])); } }
    foreach ($of['inside'] as $one) { $rows[] = Html::li(Html::div($one['title'], ['class' => 'part-value'])); }
    $asks = array_filter(array_map(static fn ($name) => isset($fields[$name]) ? t((string) $fields[$name]->title) : '', $of['asks']));
    return Html::join([
        Html::p(t('It begins: {kind}.', ['kind' => $of['kind']->called('One')]), $asks ? ' ' . t('It asks anew: {list}', ['list' => implode(', ', $asks)]) : ''),
        $isWhole && $rows ? Html::ul(['class' => 'parts'], $rows) : null,
        Person::current()->id ? Html::form(['method' => 'post', 'action' => '/do/build'], Html::input(['type' => 'hidden', 'name' => 'template', 'value' => $of['name']]), Html::button(t('Begin with it'), ['class' => 'main-button'])) : null,
    ]);
};
