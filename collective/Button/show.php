<?php
namespace Collective;

/**
 * Shows a button that somebody has made, where it stands; nothing if the current person cannot do anything with it. What leads somewhere
 * is a link, so that it can be opened beside this page and be followed by search engines; everything else is a button.
 *
 * $look can have: isAlone (what it is about is clear, because it stands on the page it is about), class.
 *
 *     $page = make('page', ['title' => 'Our rules'], olivia());
 *     $button = static fn (array $values) => make('action', ['title' => 'Read them', 'text' => '', 'place' => $page->id] + $values, olivia());
 *     Person::current(ben());
 *     str_starts_with(Button::show($button(['does' => 'open', 'opens' => 'kind:post']), $page, ['isAlone' => true]), '<a href="/posts" class="button"><svg')  →  true
 *     str_contains(Button::show($button(['does' => 'open', 'opens' => 'elsewhere', 'to' => 'https://example.org/', 'style' => 'main']), $page), '<a href="https://example.org/" class="button main-button" rel="noopener"')  →  true
 *
 * What remembers who has pressed it says how many they are, and whether one is among them.
 *
 *     $tried = make('action', ['title' => 'I have tried it', 'text' => '', 'does' => 'keep', 'after' => 'Tried', 'kinds' => ['post']], olivia()); $pie = make('post', ['title' => 'Apple pie'], ada());
 *     [str_contains(Button::show($tried, $pie), 'aria-pressed="false"'), str_contains(Button::show($tried, $pie), 'aria-label="I have tried it: Apple pie"')]  →  [true, true]
 *     Action::run("n$tried->id", $pie, [], ben());
 *     [str_contains(Button::show($tried, $pie), 'aria-pressed="true"'), str_contains(Button::show($tried, $pie), 'aria-label="Tried, one person: Apple pie"')]  →  [true, true]
 *     Person::current(Person::guest());
 *     Button::show($tried, $pie)->isEmpty()  →  true
 */
return function (Idea $button, ?Idea $on = null, array $look = []): Html {
    $icon = (string) $button->icon;
    $class = ['button', ['main' => 'main-button', 'link' => 'plain'][(string) $button->style] ?? '', $look['class'] ?? ''];
    $about = Button::target($button, $on);
    $alone = ! empty($look['isAlone']) || ! $about;
    if (in_array($button->does, ['open', 'add'], true)) {
        $address = Button::address($button, $on);
        if ($address === null) { return Html::raw(''); }
        $isAway = $address[0] !== '/';
        return Html::a(['href' => $address, 'class' => $class, 'rel' => $isAway ? 'noopener' : (str_starts_with($address, '/do/') ? 'nofollow' : null), 'title' => $button->text ?: null, 'data-does' => str_starts_with($address, '/do/') ? 'ask' : null, 'aria-label' => $alone ? null : $about->label($button->title)],
            Icon::show($icon ?: ($button->does === 'add' ? 'plus' : ($isAway ? 'external-link' : 'arrow-right'))), Html::span($button->title), $isAway ? Html::span([' ', t('(another website)')], ['class' => 'only-heard']) : null);
    }
    $isOwn = $button->does !== 'act';
    $action = Actions::find($isOwn ? "n$button->id" : (string) $button->deed);
    if (! $action || ! $about) { return Html::raw(''); }
    if (! Action::fits($action, $about) && ! Action::begins($action, $about)) { return Html::raw(''); }
    $isOn = Action::isOn($action, $about);
    $count = $button->does === 'keep' ? Button::counts($about->id)["n$button->id"] ?? 0 : 0;
    $title = $isOn && $button->after ? (string) $button->after : $button->title;
    $label = $count ? t('{what}, {count}', ['what' => $title, 'count' => Text::count($count, 'one person', '{n} people')]) : $title;
    return Action::button($action, $about, ['class' => implode(' ', array_filter(array_slice($class, 1))) ?: null, 'title' => $button->text ?: null, 'inside' => [Icon::show($icon ?: ($isOwn ? $action->icon : (string) $action->icon)), Html::span($title), $count ? Html::span(Text::number($count), ['class' => 'how-many']) : null],
        'label' => $alone ? ($count ? $label : null) : $about->label($label), 'isAlone' => $alone]);
};
