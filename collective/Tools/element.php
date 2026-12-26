<?php
namespace Collective;
return ['title' => 'Any element', 'icon' => 'shapes', 'group' => 'insert', 'order' => 44, 'about' => 'Everything that HTML has, with an example to change', 'words' => 'tag html all elements',
    'fields' => ['name' => ['title' => 'Element', 'type' => 'choice', 'required' => true, 'options' => static fn () => array_map(static fn ($element) => t($element->title) . " <$element->name>", array_filter(Elements::all(), static fn ($element) => $element->example && ! $element->keeps && ! $element->becomes))]],
    'make' => static fn (array $values): Html => Html::raw(Elements::get($values['name'])->example)];
