<?php
namespace Collective;

/**
 * Describes the question with its answers, the way search engines show them.
 *
 *     $question = make('question', ['title' => 'When do I cut roses?'], ada()); make('comment', ['parent' => $question->id, 'text' => '<p>In spring</p>'], ben()); $question->recount();
 *     $facts = Thing::described($question);
 *     [$facts['@type'], $facts['mainEntity']['name'], $facts['mainEntity']['suggestedAnswer'][0]['text']]  →  ['QAPage', 'When do I cut roses?', 'In spring']
 */
return function (Thing $question, \Closure $full): array {
    $author = $question->author();
    $good = $others = [];
    foreach (Find::kind('comment', ['parent' => $question->id, 'sort' => 'best'], Person::guest())->things(20) as $answer) {
        $facts = ['@type' => 'Answer', 'text' => Text::excerpt($answer->text, 2000), 'url' => $question->url(true) . "#thing-$answer->id", 'upvoteCount' => $answer->reactions, 'dateCreated' => Time::iso($answer->published), 'author' => ['@type' => 'Person', 'name' => $answer->author()->title, 'url' => $answer->author()->url(true)]];
        if ($answer->accepted) { $good[] = $facts; } else { $others[] = $facts; }
    }
    return ['mainEntity' => array_filter(['@type' => 'Question', 'name' => $question->title, 'text' => Text::excerpt($question->text, 3000) ?: $question->title, 'answerCount' => $question->replies, 'upvoteCount' => $question->reactions, 'dateCreated' => Time::iso($question->published),
        'author' => ['@type' => 'Person', 'name' => $author->title, 'url' => $author->url(true)], 'acceptedAnswer' => $good, 'suggestedAnswer' => $others], static fn ($value) => $value !== [])];
};
