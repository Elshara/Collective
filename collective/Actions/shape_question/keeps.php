<?php
namespace Collective;

/**
 * Whatever is changed about a question that is asked already counts at once. A new one is there when all of it has been said.
 *
 *     [Reader::find('Actions/shape_question', 'keeps')([], ['kind' => 'photo', 'question' => 'image']), Reader::find('Actions/shape_question', 'keeps')([], ['kind' => 'photo'])]  →  [true, false]
 */
return function (array $ideas, array $given): bool {
    return is_string($given['question'] ?? null) && $given['question'] !== '';
};
