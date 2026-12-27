<?php
namespace Collective;

/**
 * What stands below every page, always in the same place: the field for writing and the four buttons. Answers appear above the
 * field, unless the page is the conversation itself.
 *
 *     Person::current(ada());
 *     $html = (string) Talk::dock(Page::find('/photos'));
 *     [str_contains($html, 'href="/view?of=%2Fphotos"'), str_contains($html, 'href="/customize"'), substr_count($html, '<textarea')]  →  [true, true, 1]
 */
return function (Page $page): Html {
    $of = in_array($page->word->name, ['home', 'say', 'view', 'add', 'mine', 'customize'], true) ? '' : $page->address();
    return Html::section(['class' => 'dock', 'data-does' => 'talk', 'data-person' => Person::current()->id, 'aria-label' => t('What do you want to do?')],
        Html::div(['class' => 'talk-sheet'], Html::div(['class' => 'talk-log', 'role' => 'log', 'aria-live' => 'polite', 'aria-relevant' => 'additions']), Html::button(Icon::show('x'), ['type' => 'button', 'class' => 'plain round sheet-close', 'aria-label' => t('Close'), 'hidden' => true])),
        Talk::field($page),
        Html::ul(['class' => 'dock-ways'], array_map(static fn ($one) => Html::li(Html::a(['href' => $one[0], 'data-does' => 'ask', 'class' => 'dock-way', 'title' => $one[3]], Icon::show($one[2]), $one[1])), Talk::buttons($of))));
};
