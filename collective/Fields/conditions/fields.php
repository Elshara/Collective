<?php
namespace Collective;

/**
 * The three parts of a condition: which field, how it is compared, and with what. The fact "among" says which fields
 * there are (name => title); if it is missing, it is every field by which lists can be filtered.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer']]);
 *     [array_keys($field->fields()), $field->fields()['field']->options()]  →  [['field', 'is', 'value'], ['deal' => 'Offer']]
 *     isset((new Field('where', ['type' => 'conditions']))->fields()['field']->options()['tags'])  →  true
 */
return function (Field $field, ?array $row = null): array {
    $among = $field->among;
    $usual = static fn (): array => array_map(static fn ($one) => t((string) $one->title), (new View([]))->fields());
    $conditions = static function (): array {
        $words = array_filter(Conditions::all(), static fn ($word) => ! $word->inner && ! in_array('done', (array) $word->suits, true));
        uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
        return array_map(static fn ($word) => t((string) $word->title), $words);
    };
    return Field::list([
        'field' => ['type' => 'choice', 'title' => 'Which field?', 'required' => true, 'grows' => true, 'options' => $among === null ? $usual : ($among instanceof \Closure ? $among : (array) $among)],
        'is' => ['type' => 'choice', 'title' => 'Comparison', 'default' => 'is', 'required' => true, 'options' => $conditions],
        'value' => ['title' => 'With what?', 'most' => 500],
    ]);
};
