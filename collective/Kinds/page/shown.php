<?php
namespace Collective;

/**
 * Shows a page: its title, and below it everything that stands on it, one after the other. Nobody else sees a page before it is published:
 * that is said above it, with the question that is still open.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => '<p>Come in</p>'], olivia()); $post = make('post', ['title' => 'Roses'], ada()); $page->add($post);
 *     make('text', ['text' => '<p>See you</p>', 'place' => $page->id], olivia()); make('text', ['text' => '<p>For me</p>', 'place' => $page->id, 'audience' => 'me'], olivia());
 *     $html = (string) $page->word()->shown($page);
 *     [str_starts_with($html, "<article class=\"page\" data-idea=\"$page->id\"><h1>Welcome</h1>"), str_contains($html, 'Come in'), str_contains($html, 'Roses'), str_contains($html, 'See you'), str_contains($html, 'For me')]  →  [true, true, true, true, false]
 *     $page->state = 'draft'; $page->save(); Person::current(olivia());
 *     str_contains($page->word()->shown($page), 'Nobody else can see this page yet.')  →  true
 *     str_contains($page->word()->shown($page), 'action="/do/release"')  →  true
 *     str_contains(make('page', ['title' => 'New', 'text' => ''], olivia())->word()->shown(make('page', ['title' => 'New', 'text' => ''], olivia())), 'Nothing stands on this page yet.')  →  true
 */
return static function (Idea $page): Html {
    $seen = $page->standing();
    // What somebody does not see still counts for the places of the others
    $parts = Idea::beside(array_map(static fn ($one) => [isset($seen[$one->id]) ? Idea::asPart($one) : Html::raw(''), (string) $one->width], array_values(array_filter(Idea::many($page->held()), static fn ($one) => in_array($one->state, ['public', 'away'], true)))));
    $open = $page->state === 'draft' ? array_values(Talk::missing($page))[0] ?? null : null;
    return Html::article(['class' => 'page', 'data-idea' => $page->id], Html::h1($page->title),
        $page->state !== 'draft' ? null : Html::div(['class' => 'note'], Icon::show('eye-off'), Html::span(t('Nobody else can see this page yet.')),
            $open ? Html::a(t((string) ($open->ask ?? $open->title)), ['href' => "/do/edit?about=$page->id", 'data-does' => 'ask']) : Action::button('release', $page, ['inside' => t('Publish it'), 'class' => 'small-button', 'isAlone' => true])),
        $page->text === '' ? null : Html::div(['class' => 'part part-text'], $page->contents('body')), $parts,
        ! $parts && $page->text === '' && Person::current()->may('edit', $page) ? Html::p(['class' => 'note'], Icon::show('plus'), Text::html('Nothing stands on this page yet. {insert} puts something on it.', ['insert' => Html::a(Menu::at($page->url())->called('insert') ?: t('Add'), ['href' => Menu::at($page->url())->address(Person::current()->may('shape') ? 'insert' : 'file/new'), 'data-does' => 'ask'])])) : null);
};
