<?php
namespace Collective;

/**
 * Lists what stands on a page, in its order, for whoever may change it. Each entry leads to what can be done with that part. What is not finished,
 * and what fewer people see than the page, says so.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => '<p>Come in</p>'], olivia()); $text = make('text', ['text' => '<p>See you on Sunday</p>', 'place' => $page->id], olivia());
 *     make('view', ['title' => 'Roses', 'view' => ['kinds' => ['photo']], 'place' => $page->id, 'audience' => 'members'], olivia());
 *     Person::current(olivia()); $menu = new Page(Pages::get('manage'), '/manage', [], ['of' => $page->url()]);
 *     array_column(Menu::parts($menu, $page), 'says', 'title')  →  ['Come in' => 'Text', 'See you on Sunday' => 'Text', 'Roses' => 'List · Members can see it']
 *     Menu::parts($menu, $page)[1]['address'] === '/manage?of=' . rawurlencode($page->url() . "#idea-$text->id")  →  true
 *     Person::current(ada());
 *     Menu::parts($menu, $page)  →  []
 */
return function (Page $page, Idea $of): array {
    $person = Person::current();
    if ($of->kind !== 'page' || ! $person->may('edit', $of)) { return []; }
    $path = strtok(Menu::of($page), '?#');
    $entries = $of->text === '' ? [] : [['title' => Text::excerpt($of->text, 60), 'address' => "/do/edit?about=$of->id&step=text", 'icon' => 'letter-text', 'says' => Kinds::get('text')->called('One'), 'asks' => true]];
    foreach (Idea::many($of->held()) as $part) {
        if (! $person->sees($part)) { continue; }
        $says = [$part->word()->called('One'), $part->state === 'draft' ? t('not finished yet') : ($part->gate === $of->id || $part->audience === $of->audience ? '' : Idea::shownTo($part))];
        $entries[] = ['title' => $part->headline(60), 'address' => '/manage?of=' . rawurlencode("$path#idea-$part->id"), 'icon' => $part->word()->icon, 'says' => implode(' · ', array_filter($says)), 'asks' => true];
    }
    return $entries;
};
