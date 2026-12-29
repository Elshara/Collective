<?php
namespace Collective;

/**
 * Shows what has been said so far, each value leading to its question, and the button that finishes it. What can be added is folded.
 * Where each answer counts at once, all values stand there: this is the page of settings, and the one that changes a post.
 *
 *     $wizard = Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam']);
 *     $sum = (string) $wizard->sum(...$wizard->read());
 *     [str_contains($sum, 'Advertising'), str_contains($sum, 'step=text'), str_contains($sum, '>Report<')]  →  [true, true, true]
 */
return function (Wizard $wizard, array $fields, array $values): Html {
    $sentences = $wizard->action->can('sentences') ? $wizard->action->sentences($wizard->ideas, $wizard->sent + $wizard->given) : [];
    preg_match_all('/\{(\w+)\}/', implode(' ', $sentences), $match);
    $finish = $wizard->finish();
    [$said, $more] = $wizard->values(array_diff_key($fields, array_flip($match[1])), $values);
    $steps = array_keys($wizard->steps());
    $back = $steps ? $wizard->address(end($steps)) : (string) ($wizard->look['back'] ?? '');
    $previous = $back !== '' ? Html::a(t('Previous'), ['href' => $back, 'class' => 'button', 'data-walks' => $steps ? 'on' : 'back']) : null;
    return Html::join([
        $wizard->example ? Html::p(Example::place($wizard->example), ['class' => 'ask-count']) : null,
        $sentences ? $wizard->told($sentences, $fields, $values) : null, $said,
        $finish ? Html::form(['method' => 'post', 'action' => $finish['to'], 'data-does' => 'act', 'class' => 'ask-done'], ($finish['says'] ?? '') === '' ? null : Html::p($finish['says'], ['class' => 'ask-says', 'id' => Field::id('says')]), array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]), array_keys($finish['sends']), $finish['sends']), $wizard->seal(),
            Html::div(['class' => 'buttons'], Html::button($finish['title'], ['class' => $wizard->action->isDangerous ? 'main-button bad-button' : 'main-button', 'aria-describedby' => ($finish['says'] ?? '') === '' ? null : Field::id('says')]), $previous)) : null,
        $wizard->action->can('below') ? $wizard->action->below($wizard->ideas, $wizard->sent + $wizard->given) : null,
        $more, $wizard->action->can('besides') ? $wizard->action->besides($wizard->ideas, $wizard->sent + $wizard->given) : null,
        ! $finish && $previous ? Html::div(['class' => 'buttons'], $previous) : null,
        $finish && ! empty($finish['besides']) ? Menu::besides($finish['besides']) : null,
        $wizard->look['more'] ?? null,
    ]);
};
