<?php
namespace Collective;

/**
 * Shows the solution, if there is one.
 *
 *     $question = make('question', [], ada()); $answer = make('comment', ['parent' => $question->id, 'text' => '<p>Cut them in spring</p>'], ben()); $question->recount();
 *     $question->word()->inside($question)->isEmpty()  →  true
 *     Action::run('solved', $answer, [], ada());
 *     str_contains($question->word()->inside($question), 'Cut them in spring')  →  true
 */
return function (Idea $question, bool $isWhole = false): Html {
    $answer = $question->solution ? Idea::get((int) $question->solution) : null;
    if (! $answer || $answer->state !== 'public') { return $question->replies ? Html::raw('') : Html::p(['class' => 'muted small'], t('Nobody has answered yet.')); }
    return Html::div(['class' => 'solution'], Html::p(['class' => 'small'], Icon::show('circle-check'), ' ', Html::b(t('Solution by {name}', ['name' => $answer->author()->title]))), Html::p(Text::excerpt($answer->text, $isWhole ? 500 : 200)), Html::a(t('Read the whole answer'), ['href' => $question->url() . "#idea-$answer->id", 'class' => 'small', 'aria-label' => $question->label(t('Read the whole answer'))]));
};
