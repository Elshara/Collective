<?php
namespace Collective;

return ['title' => 'People', 'about' => 'Members, their roles and their state, one by one or many at once', 'menu' => 'people', 'icon' => 'users', 'door' => 20, 'doors' => ['' => ['Look after people', 'user-cog']], 'who' => ['moderator'], 'part' => 'manage', 'group' => 'People', 'order' => 20, 'view' => static fn (Page $page): View => new View(['id' => 'people', 'title' => t('People'), 'kinds' => ['person'], 'states' => ['public', 'waiting', 'hidden', 'deleted'], 'where' => [['origin', empty($page->query['away']) ? 'empty' : 'filled', '']], 'sort' => 'newest', 'sorts' => ['newest', 'oldest', 'title', 'active', 'popular'], 'display' => 'table', 'displays' => ['table', 'people', 'list'], 'bulk' => true, 'muted' => true,
    'columns' => ['title', 'role', 'state', 'published', 'active', 'followers', 'menu'], 'size' => 50, 'icon' => 'users'], array_diff_key($page->query, ['away' => 0]), empty($page->query['away']) ? '/manage/people' : '/manage/people?away=1'), 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $page->views = ['/manage/people' => [t('Everybody'), 'users'], '/manage/people?where[0][0]=role&where[0][1]=filled&where[0][2]=1' => [t('Moderators and administrators'), 'shield'], '/manage/people?states=waiting' => [t('Want to join'), 'user-plus'], '/manage/people?states=hidden' => [t('Suspended'), 'user-x'], '/manage/people?away=1' => [t('From other networks'), 'globe']];
    $view = $page->view();
    $isAdministrator = in_array('administrator', Person::current()->rank(), true);
    $page->buttons = [$isAdministrator ? Html::a(['href' => '/do/add_person', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('user-plus'), t('Add a person')) : null, Html::a(['href' => '/do/invite_friends', 'class' => 'button', 'data-does' => 'ask'], Icon::show('mail-plus'), t('Invite')),
        $isAdministrator ? Html::a(['href' => '/import?kind=person', 'class' => 'button'], Icon::show('upload'), t('Import')) : null, $isAdministrator ? Html::a(['href' => '/export?all=' . rawurlencode($view->sealed()), 'class' => 'button'], Icon::show('download'), t('Export')) : null];
    return $view->show();
}];
