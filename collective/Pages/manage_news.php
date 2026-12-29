<?php
namespace Collective;

return ['title' => 'What is new', 'about' => 'What has changed in the program, the newest first', 'menu' => 'help/learn', 'icon' => 'sparkles', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'Behind it', 'order' => 60, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $text = (string) @file_get_contents(NF_APP_BASE . '/CHANGELOG.md');
    $text = preg_replace('/\A.*?(?=^## )/ms', '', $text); // without the title, which this page has already
    $text = preg_replace('/\]\((?!https?:)([\w.\/-]+)\)/', '](https://github.com/Elshara/Collective/blob/HEAD/$1)', $text);
    return Html::div(['class' => 'card prose'], Html::raw(Markup::html($text, 'markdown')));
}];
