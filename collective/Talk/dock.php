<?php
namespace Collective;

/**
 * What stands below every page, always in the same place: the field for writing and the buttons. Answers appear above the field, unless
 * the page is the conversation itself. Visitors have the buttons only; and while something is asked, its answer is the only field.
 *
 *     Person::current(ada());
 *     $html = (string) Talk::dock(Page::find('/photos'));
 *     [str_contains($html, 'href="/view?of=%2Fphotos"'), str_contains($html, 'href="/customize"'), substr_count($html, '<textarea')]  →  [true, true, 1]
 *     Person::current(Person::guest());
 *     $html = (string) Talk::dock(Page::find('/photos'));
 *     [str_contains($html, 'href="/sign-up?go=%2Fphotos"'), str_contains($html, '<form')]  →  [true, false]
 */
return function (Page $page): Html {
    $of = in_array($page->word->name, ['home', 'say', 'view', 'add', 'mine', 'customize', 'sign_in', 'sign_up'], true) || $page->status !== 200 ? '' : $page->address();
    $person = Person::current();
    // Whoever signs in from here comes back to here
    $from = Page::back((string) (is_string($page->query['go'] ?? null) ? $page->query['go'] : ''), '') ?: (in_array($page->word->name, ['home', 'sign_in', 'sign_up', 'sitemap'], true) || ! in_array($page->status, [200, 401], true) ? '' : $page->address());
    $purpose = Talk::purpose($page);
    return Html::section(['class' => 'dock', 'id' => 'dock', 'tabindex' => '-1', 'data-does' => $purpose === 'build' ? 'talk' : null, 'data-person' => $person->id ?: null, 'aria-label' => t('What do you want to do?')],
        $purpose !== 'build' ? null : Html::div(['class' => 'talk-sheet'], Html::div(['class' => 'talk-log', 'role' => 'log', 'aria-live' => 'polite', 'aria-relevant' => 'additions']), Html::button(Icon::show('x'), ['type' => 'button', 'class' => 'plain round sheet-close', 'aria-label' => t('Close'), 'hidden' => true])),
        Talk::field($page),
        Html::ul(['class' => 'dock-ways'], array_map(static fn ($one) => Html::li(Html::a(['href' => $one[0], 'data-does' => $one[4] ? 'ask' : null, 'aria-current' => strtok($one[0], '?') === $page->path ? 'page' : null, 'rel' => str_starts_with($one[0], '/sign-') ? 'nofollow' : null, 'class' => 'dock-way', 'title' => $one[3]], Icon::show($one[2]), $one[1])), Talk::buttons($of, $from))));
};
