<?php
namespace Collective;

/**
 * Finds the things that have been entered: by number, address, @name or title.
 *
 *     $rose = make('photo', ['title' => 'Rose']); $field = new Field('about', ['type' => 'thing', 'kinds' => ['photo']]);
 *     $field->read("Rose #$rose->id") === $rose->id  →  true
 *     $field->read("https://network.example/photos/$rose->id-rose") === $rose->id  →  true
 *     $field->read('')  →  null
 *     $field->read('Nothing like that')  →  throws
 *     (new Field('who', ['type' => 'people']))->read('@ada, @ben') === [ada()->id, ben()->id]  →  true
 */
return function (Field $field, mixed $sent, mixed $before = null): int|array|null {
    $ids = [];
    $kinds = $field->type()->is('person') || $field->type()->is('people') ? ['person'] : (array) $field->kinds;
    foreach (is_array($sent) ? $sent : ($field->many ? preg_split('/\s*[,;\n]\s*/', (string) (is_scalar($sent) ? $sent : '')) : [$sent]) as $text) {
        $text = is_scalar($text) ? trim((string) $text) : '';
        if ($text === '') { continue; }
        $thing = Thing::written($text, $kinds);
        if (! $thing || $kinds && ! in_array($thing->kind, $kinds, true) || ! in_array($thing->id, (array) $before, true) && ! Person::current()->sees($thing)) { throw new Problem(t('“{text}” was not found.', ['text' => mb_strimwidth($text, 0, 60, '…')]), $field->name); }
        $ids[$thing->id] = $thing->id;
    }
    if (! $ids) { return null; }
    return $field->many ? array_values($ids) : reset($ids);
};
