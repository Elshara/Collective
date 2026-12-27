<?php
namespace Collective;

/**
 * Asks in sentences with blanks: "One of them is called {title}. It holds {parts}." Each sentence answers one of the four
 * questions, what, how, why or who, and says so to those who listen. What stands in no sentence is not asked.
 *
 *     $fields = Field::list(['title' => ['title' => 'Name', 'required' => true], 'sort' => ['type' => 'choice', 'title' => 'Order', 'options' => ['a' => 'Newest'], 'required' => true]]);
 *     $html = (string) Form::sentences(['what' => 'It is called {title}.', 'how' => 'First comes {sort}.'], $fields, ['title' => 'Roses'], ['title' => 'This name is taken already.']);
 *     [str_contains($html, 'It is called <span'), str_contains($html, 'What goes where?'), str_contains($html, 'value="Roses"'), str_contains($html, 'This name is taken already.')]  →  [true, true, true, true]
 *     strip_tags(Form::sentences(['what' => 'Nothing is {unknown} here.'], [], []))  →  'What goes where?Nothing is  here.'
 */
return function (array $sentences, array $fields, array $values = [], array $problems = []): Html {
    $titles = ['what' => t('What goes where?'), 'how' => t('How is it seen, and when?'), 'why' => t('What is it for?'), 'who' => t('Who can do it, and where?')];
    $lines = [];
    foreach ($sentences as $question => $text) {
        $parts = $wrong = [];
        $isGroup = false;
        foreach (preg_split('/\{(\w+)\}/', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $n => $part) {
            // Behind a group of small ones that can be ticked, a full stop would stand alone in a line
            if ($n % 2 === 0) { $parts[] = $isGroup ? preg_replace('/^\./', '', $part) : $part; $isGroup = false; continue; }
            if (! isset($fields[$part])) { continue; }
            $isGroup = $fields[$part]->type()->is('choices') && count($fields[$part]->options()) > 4;
            $parts[] = Form::blank($fields[$part], $values[$part] ?? $fields[$part]->default, $problems[$part] ?? '');
            if (isset($problems[$part])) { $wrong[] = Html::p($problems[$part], ['class' => 'problem', 'id' => Field::id($part) . '-problem']); }
        }
        $lines[] = Html::fieldset(['class' => 'fills'], isset($titles[$question]) ? Html::legend($titles[$question]) : null, Html::p(['class' => 'fills-line'], $parts), $wrong);
    }
    return Html::div(['class' => 'fills-all'], $lines);
};
