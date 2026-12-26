<?php
namespace Collective;

/** A table for spreadsheet programs: one line for each thing, one column for each field. */
return ['title' => 'Table (CSV)', 'about' => 'For spreadsheet programs such as Excel, Numbers or LibreOffice', 'icon' => 'table', 'ending' => 'csv', 'type' => 'text/csv; charset=utf-8', 'for' => ['export'], 'order' => 23, 'isFile' => true,
    'begin' => static fn (array $about): string => Table::write([Format::columns((array) ($about['kinds'] ?? []))]),
    'item' => static function (Thing $thing, array $about): string {
        $fields = Field::all($thing->kind);
        $cells = [];
        foreach (Format::columns((array) ($about['kinds'] ?? [])) as $name) {
            $value = match ($name) { 'person' => $thing->kind === 'person' ? '' : $thing->author()->name, 'place' => $thing->place ? (Thing::get($thing->place)?->name ?: (string) $thing->place) : '', 'url' => $thing->url(true), 'tags' => implode(', ', $thing->tags()), 'published', 'created', 'changed' => $thing->$name ? Time::iso($thing->$name) : '', 'text' => $thing->text, default => null };
            if ($value === null) {
                $field = $fields[$name] ?? null;
                $value = $thing->$name;
                $value = $value === null || $field && ! Field::visible($field, $thing) ? '' : ($field && ! $field->type()->is('files') ? $field->text($value) : ($field ? implode(' ', array_map(static fn ($file) => (str_starts_with($file['url'], '/') ? Request::origin() : '') . $file['url'], File::list($value))) : $value));
            }
            // A spreadsheet program must not take what somebody has written for a formula
            $value = (string) $value;
            $cells[] = preg_match('/^[=+@\t\r-]/', $value) && ! is_numeric($value) ? "'$value" : $value;
        }
        return substr(Table::write([$cells]), 3); // without the mark at the beginning of the file
    }];
