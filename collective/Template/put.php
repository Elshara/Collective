<?php
namespace Collective;

/**
 * Puts the parts of a template into something that is being built. A text is added to what is there already, lists grow, and
 * everything else is replaced. Parts for which there is no room are left out; returns their titles.
 *
 *     Person::current(ada()); $template = Template::of(Template::keep(make('event', ['title' => 'Tea', 'text' => '<p>Bring a cup</p>', 'tags' => ['tea'], 'seats' => 8], ada()), 'Tea time'));
 *     $event = Talk::begin(Kinds::get('event'), "Picnic\nBy the lake"); $event->tags = ['lake'];
 *     Template::put($template, $event)  →  []
 *     [$event->title, $event->text, $event->tags, $event->seats]  →  ['Tea', '<p>By the lake</p><p>Bring a cup</p>', ['lake', 'tea'], 8]
 *     Template::put($template, Talk::begin(Kinds::get('post'), 'Hello'))  →  ['Places']
 */
return function (array $template, Idea $draft): array {
    $fields = Field::askedIn($draft->kind, Idea::get($draft->place));
    $from = Field::all($template['kind']->name);
    $left = [];
    foreach ($template['parts'] as $name => $value) {
        $field = $fields[$name] ?? null;
        if (! $field || $name === 'place' && ! array_key_exists((string) $value, $field->options())) { $left[] = t((string) ($from[$name]?->title ?? $name)); continue; }
        if ($field->type()->is('rich')) { $value = $draft->$name . $value; }
        elseif (is_array($value) && array_is_list($value) && ! $field->type()->is('files')) { $value = array_values(array_unique([...(array) $draft->$name, ...$value], SORT_REGULAR)); }
        $draft->$name = $value;
    }
    $draft->save();
    foreach ($template['inside'] as $n => $one) { if (Kinds::exists($one['kind']) && $draft->takes($one['kind'])) { Idea::make($one['kind'], ['title' => $one['title'], 'text' => $one['text'], 'place' => $draft->id, 'position' => $n + 1], Person::current())->save(); } }
    return $left;
};
