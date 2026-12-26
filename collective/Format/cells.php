<?php
namespace Collective;

/**
 * Returns what a thing has in the given columns, for tables: texts, numbers, and moments as \DateTimeImmutable.
 *
 *     $song = make('product', ['title' => 'Tulips', 'price' => ['amount' => 5, 'currency' => 'EUR'], 'published' => 86400], ada());
 *     [$title, $person, $published, $views] = Format::cells($song, ['title', 'person', 'published', 'views']);
 *     [$title, $person, $published->getTimestamp(), $views]  →  ['Tulips', 'ada', 86400, 0]
 */
return static function (Thing $thing, array $columns): array {
    $fields = Field::all($thing->kind);
    $cells = [];
    foreach ($columns as $name) {
        $value = match ($name) {
            'person' => $thing->kind === 'person' ? '' : $thing->author()->name,
            'place' => $thing->place ? (Thing::get($thing->place)?->name ?: (string) $thing->place) : '',
            'about' => $thing->parent ? (string) Thing::get($thing->parent)?->url(true) : '',
            'url' => $thing->url(true), 'tags' => implode(', ', $thing->tags()), 'text' => $thing->text,
            'email' => $thing->kind === 'person' ? (string) Db::value('SELECT email FROM {account} WHERE screen_name = ?', [$thing->name]) : '',
            'published', 'created', 'changed' => $thing->$name ? new \DateTimeImmutable('@' . $thing->$name) : '',
            'state', 'audience', 'language', 'kind', 'name' => (string) $thing->$name,
            'id', 'replies', 'reactions', 'views' => (int) $thing->$name,
            default => null,
        };
        if ($value === null) {
            $field = $fields[$name] ?? null;
            $value = $thing->$name;
            if ($value === null || $value === '' || $value === [] || $field && ! Field::visible($field, $thing)) { $value = ''; }
            elseif ($field && $field->type()->is('files')) { $value = implode(' ', array_map(static fn ($file) => (str_starts_with($file['url'], '/') ? Request::origin() : '') . $file['url'], File::list($value))); }
            elseif ($field && $field->type()->is('number') && is_numeric($value)) { $value += 0; }
            elseif ($field && $field->type()->is('moment') && is_numeric($value)) { $value = new \DateTimeImmutable("@$value"); }
            elseif ($field) { $value = $field->text($value); }
        }
        $cells[] = is_scalar($value) || $value instanceof \DateTimeImmutable ? $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    return $cells;
};
