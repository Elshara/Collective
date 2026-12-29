<?php
namespace Collective;

/**
 * What stands on the page, or in the album, that is open: each with everything that can be done with it there.
 *
 *     $page = make('page', ['title' => 'Tea room'], olivia());
 *     $part = make('text', ['text' => 'Nine to five', 'place' => $page->id], olivia());
 *     Person::current(olivia());
 *     $parts = Menu::at($page->url())->holds('edit/parts');
 *     [$parts[0]['title'], $parts[0]['says'], $parts[0]['branch']]  →  ['Nine to five', 'Text', "edit/part/$part->id"]
 *     Menu::at('/posts')->holds('edit/parts')  →  []
 */
return function (Menu $menu): array {
    $idea = $menu->idea;
    if (! $idea || $menu->part || ! $menu->person->may('edit', $idea) || ! $idea->word()->holds && $idea->kind !== 'page') { return []; }
    $parts = [];
    foreach (Idea::many(array_slice($idea->held(), 0, 40)) as $part) {
        if (! $menu->person->sees($part)) { continue; }
        $says = [$part->word()->called('One'), $part->state === 'draft' ? t('not finished yet') : ($part->gate === $idea->id || $part->audience === $idea->audience ? '' : Idea::shownTo($part))];
        $parts[] = ['title' => $part->headline(50), 'icon' => (string) $part->word()->icon, 'says' => implode(' · ', array_filter($says)), 'branch' => "edit/part/$part->id", 'isLater' => true];
    }
    return $parts;
};
