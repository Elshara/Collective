<?php
namespace Collective;

/**
 * Describes an idea completely, in a form that every program can read: for the API, exports, webhooks and other networks of
 * this kind. Only what the person may see is in it.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>', 'tags' => ['garden']], ada());
 *     $record = $post->record();
 *     [$record['kind'], $record['title'], $record['person']['name'], $record['tags'], $record['url'] === $post->url(true)]  →  ['post', 'Roses', 'ada', ['garden'], true]
 *     make('product', ['title' => 'Spade', 'price' => ['amount' => '5.00', 'currency' => 'EUR'], 'deal' => 'sell'])->record()['values']['price']  →  ['amount' => '5.00', 'currency' => 'EUR']
 *     isset(ada()->record(ben())['values']['birthday'])  →  false
 */
return function (Idea $idea, ?Person $person = null): array {
    $person ??= Person::current();
    $origin = Request::origin();
    $full = static function (mixed $value) use (&$full, $origin) {
        if (is_array($value)) { return array_map($full, $value); }
        return is_string($value) ? (preg_match('@^/files/\S+$@D', $value) ? $origin . $value : (str_contains($value, '<') ? Text::absolute($value) : $value)) : $value;
    };
    $card = static fn (?Idea $one) => $one && $one->id ? array_filter(['id' => $one->id, 'kind' => $one->kind, 'name' => $one->name, 'title' => $one->headline(), 'url' => $one->url(true), 'picture' => $full($one->picture)], static fn ($value) => $value !== '') : null;
    $values = [];
    foreach (Field::all($idea->kind) as $name => $field) {
        if ($field->column && isset(Idea::COLUMNS[$name]) || $name === 'tags' || $field->inner) { continue; }
        $value = $idea->$name;
        if ($value === null || $value === '' || $value === [] || ! Field::visible($field, $idea, $person)) { continue; }
        $values[$name] = $full($value);
    }
    $time = static fn (int $time) => $time ? Time::iso($time) : null;
    return array_filter([
        'id' => $idea->id, 'kind' => $idea->kind, 'name' => $idea->name, 'url' => $idea->url(true), 'title' => $idea->title, 'summary' => $idea->summary, 'text' => $full($idea->text), 'tags' => $idea->tags(), 'language' => $idea->language,
        'person' => $idea->kind === 'person' ? null : $card($idea->author()), 'place' => $card($idea->place ? Idea::get($idea->place) : null), 'about' => $card($idea->parent ? Idea::get($idea->parent) : null), 'shared' => $card($idea->shared ? Idea::get((int) $idea->shared) : null),
        'state' => $idea->state, 'audience' => $idea->audience, 'created' => $time($idea->created), 'published' => $time($idea->published), 'changed' => $time($idea->changed), 'ends' => $time($idea->ends), 'picture' => $full($idea->picture), 'values' => $values,
        'parts' => $idea->kind === 'page' ? array_values(array_map($card, $idea->standing($person))) : null,
        'counts' => array_filter(['replies' => $idea->replies, 'reactions' => $idea->reactions, 'shares' => $idea->shares, 'views' => $idea->views, 'followers' => $idea->followers, 'members' => $idea->kind === 'tag' && ! $person->id ? 0 : $idea->members]), 'rating' => $idea->rating ? round($idea->rating, 2) : null,
    ], static fn ($value) => $value !== null && $value !== '' && $value !== []);
};
