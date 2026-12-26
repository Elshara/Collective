<?php
namespace Collective;

/**
 * Returns what an idea has in the given columns, for tables: texts, numbers, and moments as \DateTimeImmutable.
 *
 *     $song = make('product', ['title' => 'Tulips', 'price' => ['amount' => 5, 'currency' => 'EUR'], 'published' => 86400], ada());
 *     [$title, $person, $published, $views] = Format::cells($song, ['title', 'person', 'published', 'views']);
 *     [$title, $person, $published->getTimestamp(), $views]  →  ['Tulips', 'ada', 86400, 0]
 *     $space = make('space', ['title' => 'Roses', 'name' => 'roses']); $album = make('album', ['place' => $space->id]);
 *     Format::cells(make('photo', ['place' => $album->id, 'position' => 2]), ['place', 'inside', 'position']) === ['roses', $album->id, 2]  →  true
 */
return static function (Idea $idea, array $columns): array {
    $fields = Field::all($idea->kind);
    $cells = [];
    foreach ($columns as $name) {
        $value = match ($name) {
            'person' => $idea->kind === 'person' ? '' : $idea->author()->name,
            'place' => $idea->place ? (string) Space::around(Idea::get($idea->place))?->name : '',
            'inside' => $idea->parent || ! ($holder = $idea->place ? Idea::get($idea->place) : null) || $holder instanceof Space ? '' : $holder->id,
            'about' => $idea->parent ? (string) Idea::get($idea->parent)?->url(true) : '',
            'url' => $idea->url(true), 'tags' => implode(', ', $idea->tags()), 'text' => $idea->text,
            'email' => $idea->kind === 'person' ? (string) Db::value('SELECT email FROM {account} WHERE screen_name = ?', [$idea->name]) : '',
            'published', 'created', 'changed' => $idea->$name ? new \DateTimeImmutable('@' . $idea->$name) : '',
            'state', 'audience', 'language', 'kind', 'name' => (string) $idea->$name,
            'id', 'replies', 'reactions', 'views' => (int) $idea->$name,
            default => null,
        };
        if ($value === null) {
            $field = $fields[$name] ?? null;
            $value = $idea->$name;
            if ($value === null || $value === '' || $value === [] || $field && ! Field::visible($field, $idea)) { $value = ''; }
            elseif ($field && $field->type()->is('files')) { $value = implode(' ', array_map(static fn ($file) => (str_starts_with($file['url'], '/') ? Request::origin() : '') . $file['url'], File::list($value))); }
            elseif ($field && $field->type()->is('number') && is_numeric($value)) { $value += 0; }
            elseif ($field && $field->type()->is('moment') && is_numeric($value)) { $value = $value ? new \DateTimeImmutable("@$value") : ''; }
            elseif ($field) { $value = $field->keeps === 'json' ? $value : $field->text($value); }
        }
        $cells[] = is_scalar($value) || $value instanceof \DateTimeImmutable ? $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    return $cells;
};
