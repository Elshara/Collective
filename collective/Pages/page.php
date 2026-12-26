<?php
namespace Collective;

return ['title' => 'Page', 'inner' => true, 'keep' => 300, 'show' => static function (Page $page): ?Html {
    $idea = $page->idea;
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($page->word->name === 'page' && $page->path !== rawurldecode($idea->url())) { return $page->go($idea->url(), 301); }
    $page->title = $page->path === '/' ? (string) Setting::get('name') : $idea->title;
    $page->description = $idea->summary ?: Text::excerpt($idea->text, 200);
    $page->picture = $idea->picture;
    $page->hasHeading = false;
    if ($page->path !== '/') { $page->facts[] = Idea::described($idea); }
    $blocks = (array) $idea->blocks;
    $mayEdit = Person::current()->may('edit', $idea);
    return Html::join([$mayEdit ? Html::div(['class' => 'row page-tools'], Html::a(['href' => "/build?about=$idea->id", 'class' => 'button small-button'], Icon::show('layout'), t('Arrange this page')), Html::a(['href' => "/do/edit?about=$idea->id", 'class' => 'button small-button plain'], Icon::show('settings'), t('Title and address'))) : null,
        $blocks ? Blocks::show($blocks, $idea) : Html::article(['class' => 'card idea'], Html::h1($idea->title), Html::div(['class' => 'prose'], Html::raw(Text::living($idea->text))))]);
}];
