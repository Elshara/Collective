<?php
namespace Collective;

/**
 * Describes a button that somebody has built as an entry of a menu (see Entry): there it does the same as where it stands. Null if it does nothing for whoever
 * looks at it.
 *
 *     $post = make('post', ['title' => 'Apple pie'], ada());
 *     $button = static fn (array $values) => make('action', ['text' => '', 'kinds' => ['post']] + $values, olivia());
 *     Person::current(ben());
 *     Button::entry($button(['title' => 'All of them', 'does' => 'open', 'opens' => 'kind:post']), $post)['address']  →  '/posts'
 *     $tried = $button(['title' => 'I have tried it', 'does' => 'keep', 'after' => 'Tried']);
 *     [Button::entry($tried, $post)['title'], Button::entry($tried, $post)['isOn'], Button::entry($tried)]  →  ['I have tried it', false, null]
 *     Action::run("n$tried->id", $post, [], ben());
 *     [Button::entry($tried, $post)['title'], Button::entry($tried, $post)['isOn']]  →  ['Tried', true]
 */
return function (Idea $button, ?Idea $on = null): ?array {
    $entry = ['key' => "idea:$button->id", 'title' => $button->headline(60), 'icon' => (string) ($button->icon ?: 'mouse-pointer-click'), 'says' => $button->text !== '' ? Text::excerpt($button->text, 90) : Button::says($button)];
    if (in_array($button->does, ['open', 'add'], true)) {
        $address = Button::address($button, $on);
        return $address === null ? null : $entry + ['address' => $address] + (str_starts_with($address, '/do/') ? ['asks' => true] : []);
    }
    $about = Button::target($button, $on);
    $action = Actions::find($button->does === 'act' ? (string) $button->deed : "n$button->id");
    if (! $about || ! $action || ! Action::fits($action, $about)) { return null; }
    return ($button->after && Action::isOn($action, $about) ? ['title' => (string) $button->after] : []) + $entry + Action::entry($action, $about);
};
