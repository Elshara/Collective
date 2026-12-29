<?php
namespace Collective;

return ['title' => 'Content', 'about' => 'Everything that has been posted: find it, change it, sort it, many ideas at once', 'menu' => 'settings', 'icon' => 'files', 'door' => 21, 'who' => ['moderator'], 'part' => 'manage', 'group' => 'Content', 'order' => 10, 'view' => static function (Page $page): View {
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true) || in_array($kind->name, ['comment', 'page'], true)));
    return new View(['id' => 'content', 'title' => t('Content'), 'kinds' => $kinds, 'states' => ['public', 'waiting', 'scheduled', 'hidden', 'away', 'deleted'], 'sort' => 'newest', 'display' => 'table', 'bulk' => true, 'answers' => true, 'muted' => true, 'columns' => ['title', 'person', 'place', 'state', 'published', 'replies', 'reactions', 'views', 'menu'], 'size' => 50, 'icon' => 'files', 'empty' => 'Nothing has been posted yet.'], $page->query, '/manage/content');
}, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $page->views = ['/manage/content' => [t('Everything'), 'files'], '/manage/content?states=waiting' => [t('Waiting for approval'), 'hourglass'], '/manage/content?states=scheduled' => [t('Scheduled'), 'calendar-clock'], '/manage/content?states=hidden' => [t('Hidden'), 'eye-off'], '/manage/content?states=deleted' => [t('Deleted'), 'trash']];
    $view = $page->view();
    $page->buttons = [Html::a(['href' => '/do/publish', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), t('New')), Html::a(['href' => '/import', 'class' => 'button'], Icon::show('upload'), t('Import')), Html::a(['href' => '/export?all=' . rawurlencode($view->sealed()), 'class' => 'button'], Icon::show('download'), t('Export'))];
    return $view->show();
}];
