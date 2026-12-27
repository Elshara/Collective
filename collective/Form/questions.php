<?php
namespace Collective;

/**
 * Divides the fields of a form among the same four questions that every pop-up asks: what goes where, how is it seen and when,
 * what is it for, who can do it. Each is one line that says how it is answered, and opens. A field knows from its type to which
 * question it belongs; the fact "question" says something else. $more adds something to a question that is no field.
 *
 *     $fields = Field::list(['title' => ['title' => 'Name'], 'display' => ['type' => 'display', 'title' => 'Shown as'], 'audience' => ['type' => 'audience', 'title' => 'Who can see it?']]);
 *     $html = (string) Form::questions($fields, ['title' => 'Roses']);
 *     [substr_count($html, 'class="question"'), str_contains($html, 'What goes where?'), str_contains($html, 'What is it for?')]  →  [3, true, false]
 *     strpos($html, 'How is it seen, and when?') < strpos($html, 'Who can do it, and where?')  →  true
 */
return function (array $fields, array $values = [], array $problems = [], array $more = []): Html {
    $titles = ['what' => t('What goes where?'), 'how' => t('How is it seen, and when?'), 'why' => t('What is it for?'), 'who' => t('Who can do it, and where?')];
    $of = array_fill_keys(array_keys($titles), []);
    foreach ($fields as $name => $field) { $of[isset($titles[$field->question]) ? $field->question : 'what'][$name] = $field; }
    $has = $values + array_map(static fn ($field) => $field->default, $fields);
    $html = [];
    $form = Field::id('');
    foreach ($titles as $question => $title) {
        $some = $of[$question];
        if (! $some && empty($more[$question])) { continue; }
        // What is hidden asks nothing
        if (! array_filter($some, static fn ($field) => ! $field->type()->is('hidden')) && empty($more[$question])) { $html[] = Form::fields($some, $values, $problems); continue; }
        // More options within a question only make sense beside others
        $isMixed = array_filter($some, static fn ($field) => ! $field->group);
        $rows = Form::fields($isMixed ? $some : array_map(static fn ($field) => new Field($field->name, ['group' => null] + $field->facts), $some), $values, $problems, '', "$form-q-$question");
        $isOpen = ! $html || array_intersect_key($problems, $some) || array_filter($some, static fn ($field) => $field->required && in_array($has[$field->name] ?? null, [null, '', []], true));
        $says = Form::says($some, $has);
        $html[] = Html::details(['class' => 'question', 'open' => (bool) $isOpen, 'data-does' => 'question'], Html::summary(Html::span($title, ['class' => 'question-title', 'id' => "$form-q-$question"]), ' ', Html::span($says === '' ? t('as usual') : $says, ['class' => 'question-answer', 'data-answer' => t('as usual')])), Html::div(['class' => 'question-body'], $rows, $more[$question] ?? null));
    }
    return Html::div(['class' => 'questions'], $html);
};
