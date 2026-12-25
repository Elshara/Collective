<?php
namespace Collective;

return ['title' => 'Page', 'inner' => true, 'keep' => 300, 'show' => static function (Page $page): ?Html {
    $thing = $page->thing;
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($page->word->name === 'page' && $page->path !== rawurldecode($thing->url())) { return $page->go($thing->url(), 301); }
    $page->title = $page->path === '/' ? (string) Setting::get('name') : $thing->title;
    $page->description = $thing->summary ?: Text::excerpt($thing->text, 200);
    $page->picture = $thing->picture;
    $page->hasHeading = false;
    if ($page->path !== '/') { $page->facts[] = Thing::described($thing); }
    $blocks = (array) $thing->blocks;
    $mayEdit = Person::current()->may('edit', $thing);
    return Html::join([$mayEdit ? Html::div(['class' => 'row page-tools'], Html::a(['href' => "/build?about=$thing->id", 'class' => 'button small-button'], Icon::show('layout'), t('Arrange this page')), Html::a(['href' => "/do/edit?about=$thing->id", 'class' => 'button small-button plain'], Icon::show('settings'), t('Title and address'))) : null,
        $blocks ? Blocks::show($blocks, $thing) : Html::article(['class' => 'card thing'], Html::h1($thing->title), Html::div(['class' => 'prose'], Html::raw(Text::living($thing->text))))]);
}];
