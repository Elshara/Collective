<?php
namespace Collective;

/**
 * Describes a thing completely, in a form that every program can read: for the API, exports, webhooks and other networks of
 * this kind. Only what the person may see is in it.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>', 'tags' => ['garden']], ada());
 *     $record = $post->record();
 *     [$record['kind'], $record['title'], $record['person']['name'], $record['tags'], $record['url'] === $post->url(true)]  →  ['post', 'Roses', 'ada', ['garden'], true]
 *     make('product', ['title' => 'Spade', 'price' => ['amount' => '5.00', 'currency' => 'EUR'], 'deal' => 'sell'])->record()['values']['price']  →  ['amount' => '5.00', 'currency' => 'EUR']
 *     isset(ada()->record(ben())['values']['birthday'])  →  false
 */
return function (Thing $thing, ?Person $person = null): array {
    $person ??= Person::current();
    $origin = Request::origin();
    $full = static function (mixed $value) use (&$full, $origin) {
        if (is_array($value)) { return array_map($full, $value); }
        return is_string($value) ? (preg_match('@^/files/\S+$@D', $value) ? $origin . $value : (str_contains($value, '<') ? Text::absolute($value) : $value)) : $value;
    };
    $card = static fn (?Thing $one) => $one && $one->id ? array_filter(['id' => $one->id, 'kind' => $one->kind, 'name' => $one->name, 'title' => $one->headline(), 'url' => $one->url(true), 'picture' => $full($one->picture)], static fn ($value) => $value !== '') : null;
    $values = [];
    foreach (Field::all($thing->kind) as $name => $field) {
        if ($field->column && isset(Thing::COLUMNS[$name]) || $name === 'tags' || $field->inner) { continue; }
        $value = $thing->$name;
        if ($value === null || $value === '' || $value === [] || ! Field::visible($field, $thing, $person)) { continue; }
        $values[$name] = $full($value);
    }
    $time = static fn (int $time) => $time ? Time::iso($time) : null;
    return array_filter([
        'id' => $thing->id, 'kind' => $thing->kind, 'name' => $thing->name, 'url' => $thing->url(true), 'title' => $thing->title, 'summary' => $thing->summary, 'text' => $full($thing->text), 'tags' => $thing->tags(), 'language' => $thing->language,
        'person' => $thing->kind === 'person' ? null : $card($thing->author()), 'place' => $card($thing->place ? Thing::get($thing->place) : null), 'about' => $card($thing->parent ? Thing::get($thing->parent) : null), 'shared' => $card($thing->shared ? Thing::get((int) $thing->shared) : null),
        'state' => $thing->state, 'audience' => $thing->audience, 'created' => $time($thing->created), 'published' => $time($thing->published), 'changed' => $time($thing->changed), 'ends' => $time($thing->ends), 'picture' => $full($thing->picture), 'values' => $values,
        'counts' => array_filter(['replies' => $thing->replies, 'reactions' => $thing->reactions, 'shares' => $thing->shares, 'views' => $thing->views, 'followers' => $thing->followers, 'members' => $thing->members]), 'rating' => $thing->rating ? round($thing->rating, 2) : null,
    ], static fn ($value) => $value !== null && $value !== '' && $value !== []);
};
