<?php
namespace Collective;

/**
 * Makes the way out of a wizard that has asked nothing yet: back to the menu, to the very entry that has led here; or, for a function that stands in no menu, to where
 * somebody has come from. What has been said already is kept. Without scripts, it is that entry on the page of the menu.
 *
 *     Person::current(ada());
 *     $html = (string) Wizard::of(Actions::get('publish'), [], ['kind' => 'event'])->leave();
 *     [str_contains($html, 'href="/menu/file/new#at-add-event"'), str_contains($html, 'data-returns="menu:file menu:file/new add:event"'), str_contains($html, 'Back to the menu')]  →  [true, true, true]
 *     (string) Wizard::of(Actions::get('publish'), [], ['kind' => 'event'], ['way' => [], 'back' => '/photos'])->leave()  →  '<a href="/photos" class="button" data-closes>Back</a>'
 *     Wizard::of(Actions::get('publish'), [], ['kind' => 'event'], ['way' => []])->leave()  →  null
 */
return function (Wizard $wizard): ?Html {
    $way = $wizard->way();
    $menus = array_filter($way, static fn ($one) => isset($one['branch']));
    if ($menus) { return Html::a(t('Back to the menu'), ['href' => end($menus)['address'] . '#' . Menu::anchor((string) end($way)['key']), 'class' => 'button', 'data-does' => 'returns', 'data-returns' => Menu::returns($way)]); }
    $back = (string) ($wizard->look['back'] ?? '');
    return $back === '' ? null : Html::a(t('Back'), ['href' => $back, 'class' => 'button', 'data-closes' => true]);
};
