<?php
namespace Collective;

return ['title' => 'Take a question away', 'said' => 'Taken away', 'about' => 'It is not asked any more. What has been answered is kept, and there again with the question', 'icon' => 'trash', 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true, 'fields' => ['kind' => ['type' => 'line', 'title' => 'Format', 'ask' => 'Which format asks it?', 'why' => 'Each format has its own questions.', 'required' => true], 'question' => ['type' => 'line', 'title' => 'Question', 'ask' => 'Which question is it?', 'why' => 'What has been answered stays, and is there again with the question.', 'required' => true]],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): Idea {
        [$kind, $rows, $row, $in] = Actions::get('shape_question')->row($values);
        if (! $row) { throw new Problem(t('This is not asked any more.'), '', 404); }
        if (! empty($row['isNeeded'])) { throw new Problem(t('Without this question, there would be nothing.')); }
        if ($in !== '' && count((array) Field::found($rows, $in)['fields']) < 2) { throw new Problem(t('One question has to stay. You can take away the one that holds it.')); }
        $idea = Kind::asks(Kind::own($kind, $person), Field::placed($rows, (string) $values['question'], null))->save();
        Words::forget();
        $outcome->message = t('Not asked any more: {question}', ['question' => (string) (($row['ask'] ?? '') ?: $row['title'])]);
        $outcome->go = $in === '' ? "/do/shape?kind=$kind->name" : '/do/shape_question?' . http_build_query(['kind' => $kind->name, 'question' => $in], '', '&', PHP_QUERY_RFC3986);
        return $idea;
    }];
