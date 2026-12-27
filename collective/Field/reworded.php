<?php
namespace Collective;

/**
 * Returns the answers from which people can choose, name => title, after somebody has changed the list: an answer that is only written
 * a little differently now stays the same answer, so that what has been chosen so far is not lost. If it is another word, it is another
 * answer: nobody shall have said what they have not said.
 *
 *     Field::reworded(['Smal' => 'Smal', 'l' => 'Large'], ['Small', 'Large', 'Huge'])  →  ['Smal' => 'Small', 'l' => 'Large', 'Huge' => 'Huge']
 *     Field::reworded(['Red' => 'Red', 'Green' => 'Green'], ['Blue', 'Green'])  →  ['Blue' => 'Blue', 'Green' => 'Green']
 *     Field::reworded(['Smal' => 'Small'], ['Small', 'Smal'])  →  ['Smal' => 'Small', 'Smal 2' => 'Smal']
 *     Field::reworded([], ['Yes', 'No', 'Yes'])  →  ['Yes' => 'Yes', 'No' => 'No']
 */
return function (array $was, array $titles): array {
    $titles = array_values(array_unique($titles));
    $left = array_diff($was, $titles); // these are not in the list any more
    $answers = [];
    foreach ($titles as $title) {
        $name = array_search($title, $was, true);
        if ($name === false && $left) {
            $like = array_map(static function ($had) use ($title) { similar_text(mb_strtolower((string) $had), mb_strtolower($title), $percent); return $percent; }, $left);
            if (max($like) >= 60) { $name = array_search(max($like), $like, true); unset($left[$name]); }
        }
        if ($name === false) { for ($name = $title, $n = 2; isset($was[$name]) || isset($answers[$name]); $n++) { $name = "$title $n"; } }
        $answers[$name] = $title;
    }
    return $answers;
};
