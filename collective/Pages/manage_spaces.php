<?php
namespace Collective;

return ['title' => 'Spaces', 'doors' => ['' => ['Spaces', 'layout-grid']], 'about' => 'All groups, classes and clubs', 'menu' => 'people/manage', 'icon' => 'layout-grid', 'who' => ['moderator'], 'part' => 'manage', 'group' => 'Content', 'order' => 12, 'view' => static fn (Page $page): View => new View(['id' => 'spaces', 'title' => t('Spaces'), 'kinds' => ['space'], 'states' => ['public', 'waiting', 'hidden', 'deleted'], 'sort' => 'popular', 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'person', 'state', 'members', 'joining', 'contents', 'published', 'active', 'menu'], 'size' => 50, 'icon' => 'layout-grid', 'empty' => 'There are no spaces yet.'], $page->query, '/manage/spaces'),
    'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $page->buttons = [Html::a(['href' => '/do/publish?kind=space', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), t('New space'))];
    return $page->view()->show();
}];
