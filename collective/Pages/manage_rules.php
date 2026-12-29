<?php
namespace Collective;

return ['title' => 'Permissions', 'about' => 'Who may do what, for each action and each kind of content', 'menu' => 'people/manage', 'icon' => 'shield', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'People', 'order' => 22, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    if ($page->rest) { $page->trail['/manage/rules'] = t('Permissions'); }
    $page->buttons = [Html::a(t('Roles'), ['href' => '/manage/roles', 'class' => 'button'])];
    return Rule::page($page, '/manage/rules', (string) ($page->rest[0] ?? ''));
}];
