<?php
namespace Collective;

return ['title' => 'Content', 'about' => 'Everything that has been posted: find it, change it, sort it, many ideas at once', 'icon' => 'files', 'who' => ['moderator'], 'part' => 'manage', 'level' => 'contents', 'group' => 'Content', 'order' => 10, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('The network')];
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true) || in_array($kind->name, ['comment', 'page'], true)));
    $page->tabs = ['/manage/content' => [t('Everything'), 'files'], '/manage/content?states=waiting' => [t('Waiting for approval'), 'hourglass'], '/manage/content?states=scheduled' => [t('Scheduled'), 'calendar-clock'], '/manage/content?states=hidden' => [t('Hidden'), 'eye-off'], '/manage/content?states=deleted' => [t('Deleted'), 'trash']];
    $view = new View(['id' => 'content', 'kinds' => $kinds, 'states' => ['public', 'waiting', 'scheduled', 'hidden', 'away', 'deleted'], 'sort' => 'newest', 'display' => 'table', 'bulk' => true, 'answers' => true, 'muted' => true, 'columns' => ['title', 'person', 'place', 'state', 'published', 'replies', 'reactions', 'views', 'menu'], 'size' => 50, 'icon' => 'files', 'empty' => 'Nothing has been posted yet.'], $page->query, '/manage/content');
    $page->buttons = [Html::a(['href' => '/do/publish', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), t('New')), Html::a(['href' => '/import', 'class' => 'button'], Icon::show('upload'), t('Import')), Html::a(['href' => '/export?all=' . rawurlencode($view->sealed()), 'class' => 'button'], Icon::show('download'), t('Export'))];
    return $view->show();
}];
