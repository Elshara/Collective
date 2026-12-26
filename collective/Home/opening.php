<?php
namespace Collective;

/**
 * Makes the first thing that a visitor can do here: say what they are interested in, and see at once what there is and who
 * is interested in it as well.
 *
 *     make('post', ['tags' => ['roses']]);
 *     $html = (string) Home::opening();
 *     [str_contains($html, 'action="/search"'), str_contains($html, 'href="/tag/roses"')]  →  [true, true]
 */
return function (): Html {
    $tags = Suggest::tags(8, 365);
    return Html::join([Html::form(['action' => '/search', 'class' => 'opening', 'aria-label' => t('What interests you?')],
        Html::p(['class' => 'sentence'], Text::html('I am interested in {blank}.', ['blank' => Html::input(['name' => 'words', 'class' => 'blank', 'required' => true, 'maxlength' => 100, 'size' => 14, 'aria-label' => t('What interests you?'), 'list' => $tags ? 'opening-tags' : null, 'autocomplete' => 'off'])])),
        $tags ? Html::datalist(['id' => 'opening-tags'], array_map(static fn ($tag) => Html::option(['value' => $tag]), $tags)) : null,
        Html::button(t('Show me'), ['class' => 'main-button'])),
        $tags ? Html::ul(['class' => 'tags', 'aria-label' => t('What people talk about')], array_map(static fn ($tag) => Html::li(Html::a("#$tag", ['href' => '/tag/' . rawurlencode($tag)])), $tags)) : null]);
};
