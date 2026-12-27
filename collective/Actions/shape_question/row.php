<?php
namespace Collective;

/**
 * Returns the format, its questions, and the one that is meant: [format, questions, question, the one that holds it]. What is not there is
 * said so, unless nothing was asked for.
 *
 *     $row = Reader::find('Actions/shape_question', 'row');
 *     [$row(['kind' => 'photo', 'question' => 'image'])[2]['title'], $row(['kind' => 'photo'])[2], $row([])[0]]  →  ['Photo', null, null]
 *     $row(['kind' => 'nonsense'])  →  throws
 *     $row(['kind' => 'photo', 'question' => 'nonsense'])  →  throws
 */
return function (array $values): array {
    $text = static fn (string $name): string => is_string($values[$name] ?? null) ? $values[$name] : '';
    if ($text('kind') === '') { return [null, [], null, '']; }
    $kind = Kinds::find($text('kind')) ?? throw new Problem(t('There is no such format.'), '', 404);
    $rows = Kind::asIdea($kind->name)['fields'];
    $in = $text('question') === '' ? $text('in') : (str_contains($text('question'), '.') ? strtok($text('question'), '.') : '');
    if ($in !== '' && ! isset(Field::found($rows, $in)['fields'])) { throw new Problem(t('This question holds no others.'), '', 404); }
    $row = $text('question') === '' ? null : (Field::found($rows, $text('question')) ?? throw new Problem(t('This is not asked any more.'), '', 404));
    return [$kind, $rows, $row, $in];
};
