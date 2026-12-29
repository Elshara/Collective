<?php
namespace Collective;

/**
 * Shows the rows, and an empty one where a new one belongs. Rows with more than a few fields are closed and say what is
 * in them. With JavaScript, rows can be added, removed and moved.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name']]]);
 *     $html = (string) $field->input([['name' => 'Rome']], 'stops');
 *     [str_contains($html, 'name="stops[0][name]"'), str_contains($html, 'name="stops[1][name]"'), str_contains($html, 'value="Rome"')]  →  [true, true, true]
 *     [str_contains($html, '<details'), str_contains($html, 'aria-label="Remove entry 1"'), substr_count($html, 'data-new')]  →  [false, true, 1]
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name'], 'at' => ['type' => 'time', 'title' => 'Time'], 'who' => ['title' => 'Guide'], 'note' => ['title' => 'Note']]]);
 *     $html = (string) $field->input([['name' => 'Rome', 'at' => '9:00']], 'stops');
 *     [substr_count($html, '<details'), substr_count($html, '<details open'), str_contains($html, '<summary id="f-stops-0-says"><span data-says="name">Rome</span>')]  →  [2, 1, true]
 *
 * With "isFlat", the rows stay open, and only what is rarely needed in each of them is folded.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'isFlat' => true, 'fields' => ['name' => ['title' => 'Name'], 'note' => ['title' => 'Note', 'group' => 'More']]]);
 *     $html = (string) $field->input([['name' => 'Rome']], 'stops');
 *     [str_contains($html, 'data-says'), substr_count($html, '<details class="more"')]  →  [false, 2]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $rows = $field->open($value);
    $most = (int) $field->most;
    $filled = count($rows);
    $room = $field->room($rows);
    $isWrong = ! empty($attributes['aria-invalid']);
    // All rows of a list look alike, however much there is to say in one of them
    $asked = array_filter($field->fields(), static fn ($one) => ! $one->type()->is('hidden'));
    $isFolded = ! $field->isFlat && (count($asked) > 3 || array_filter($asked, static fn ($one) => $one->isGroup || $one->folds() || $one->type()->is('rich')));
    $tool = static fn (array $does, string $title, string $icon) => Html::button(['type' => 'button', 'class' => 'round plain small-button', 'aria-label' => $title] + $does, Icon::show($icon));
    $show = static function (array $row, int $n, int $at) use ($field, $name, $isWrong, $tool, $filled, $room, $isFolded): Html {
        $isNew = $n === $filled;
        $id = Field::id("{$name}[$n]") . ($isFolded ? '-says' : '-row'); // what a folded part of this row is called after
        $contents = Html::div(['class' => 'row-fields'], Form::fields($field->fields($row), $row, [], "{$name}[$n]", $id));
        if ($isFolded) { $contents = Html::details(['open' => $isNew || $isWrong], Html::summary($field->heading($row), ['id' => $id]), $contents); }
        return Html::div(['class' => 'row-of', 'id' => $isFolded ? null : $id, 'data-row' => true, 'data-new' => $isNew, 'data-tail' => ! $isNew && $n >= $room, 'role' => 'group', 'aria-label' => t('Entry {n}', ['n' => $at])], $contents,
            Html::div(['class' => 'row-tools'], $tool(['data-moves' => 'up'], t('Move entry {n} up', ['n' => $at]), 'chevron-up'), $tool(['data-moves' => 'down'], t('Move entry {n} down', ['n' => $at]), 'chevron-down'),
                $field->isKept($row) ? null : $tool(['data-drops' => 'row'], t('Remove entry {n}', ['n' => $at]), 'close')));
    };
    $shown = array_map(static fn ($row, $n) => $show($row, $n, $n + ($n < $room || $filled >= $most ? 1 : 2)), $rows, array_keys($rows));
    if ($filled < $most) { array_splice($shown, $room, 0, [$show([], $filled, $room + 1)]); }
    return Html::div(['class' => ['rows', $field->isFlat ? 'is-flat' : ''], 'data-does' => 'rows', 'data-name' => $name, 'data-most' => $most, 'data-title' => t((string) ($field->row_title ?? 'One more'))], $shown);
};
