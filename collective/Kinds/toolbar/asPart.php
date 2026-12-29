<?php
namespace Collective;

/**
 * Shows a toolbar on its page. If nothing of it is possible there, those who may change it get to know why they see nothing.
 *
 *     Person::current(olivia());
 *     $page = make('page', ['title' => 'Rules'], olivia());
 *     $toolbar = make('toolbar', ['title' => 'Tools', 'place' => $page->id, 'entries' => [['what' => 'page:search']]], olivia());
 *     substr_count(Idea::asPart($toolbar), 'role="toolbar"')  →  1
 *     $empty = make('toolbar', ['title' => 'Nothing', 'place' => $page->id, 'entries' => [['what' => 'deed:join']]], olivia());
 *     [str_contains(Idea::asPart($empty), 'class="unseen"'), str_contains(Idea::asPart($empty), 'role="toolbar"')]  →  [true, false]
 *     Person::current(ada());
 *     Idea::asPart($empty)->isEmpty()  →  true
 */
return static function (Idea $toolbar): Html {
    $page = Idea::get($toolbar->place);
    $shown = Toolbar::show($toolbar, Menu::at($page ? $page->url() : ''));
    if (! $shown->isEmpty() || ! Person::current()->may('edit', $toolbar)) { return $shown; }
    return Html::p(['class' => 'unseen'], Icon::show('eye-off'), Html::b($toolbar->title), ' ', Html::small(t('Nothing of what stands in this toolbar is possible here.'), ['class' => 'muted']));
};
