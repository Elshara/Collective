<?php
namespace Collective;

/**
 * Returns the questions that a draft asks one after the other, and whether each has an answer: what is needed before others see it.
 * What others see already asks nothing by itself.
 *
 *     $photo = make('photo', ['title' => '', 'state' => 'draft'], ada());
 *     array_key_first(Reader::find('Actions/edit', 'open')([$photo], []))  →  'image'
 *     Reader::find('Actions/edit', 'open')([make('photo')], [])  →  []
 */
return function (array $ideas, array $given): array {
    $idea = $ideas[0] ?? null;
    if ($idea?->state !== 'draft') { return []; }
    $missing = Talk::missing($idea);
    $suggested = Example::at((string) $idea->_example)['with'] ?? []; // see Example
    $open = [];
    foreach (Field::of($idea) as $name => $field) {
        $isThere = ! in_array($idea->$name, [null, '', []], true);
        $isLeft = in_array($name, (array) $idea->_left, true); // see leave.php
        if (isset($suggested[$name])) { $open[$name] = ! isset($missing[$name]) && ! in_array($name, (array) $idea->_open, true); continue; }
        if ($isThere && in_array($name, (array) $idea->_given, true) && ! isset($missing[$name])) { continue; } // see publish/starts.php
        if (isset($missing[$name]) || $field->isAsked || $isThere && ($field->required || $field->needs)) { $open[$name] = ! isset($missing[$name]) && ($isThere || $isLeft || ! $field->isAsked); }
    }
    return $open;
};
