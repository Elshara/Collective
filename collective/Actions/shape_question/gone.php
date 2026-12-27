<?php
namespace Collective;

/**
 * Says where somebody is led whose question is not there any more, because it has been taken back: to what asked it.
 *
 *     $gone = Reader::find('Actions/shape_question', 'gone');
 *     [$gone(['kind' => 'photo', 'question' => 'image']), $gone(['kind' => 'photo', 'question' => 'smell']), $gone(['kind' => 'smell', 'question' => 'image'])]  →  [null, '/do/shape?kind=photo', '/customize']
 */
return function (array $given): ?string {
    [$kind, $question] = [is_string($given['kind'] ?? null) ? $given['kind'] : '', is_string($given['question'] ?? null) ? $given['question'] : ''];
    if (! Kinds::exists($kind)) { return '/customize'; }
    return $question === '' || Field::found(Kind::asIdea($kind)['fields'], $question) ? null : "/do/shape?kind=$kind";
};
