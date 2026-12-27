<?php
namespace Collective;

return ['title' => 'New password', 'inPerson' => true, 'frame' => 'alone', 'open' => true, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $key = (string) ($page->query['key'] ?? '');
    if ($key === '') { $page->about = t('We send you a link with which you can choose a new password.'); return Action::form(Actions::get('forget_password')); }
    if (! Account::opened('new password', $key)) { return Html::section(['class' => 'card empty'], Icon::show('clock'), Html::p(t('This link does not work any more. Please ask for a new one.')), Html::a(t('Ask for a new link'), ['href' => '/password', 'class' => 'button'])); }
    return Action::form(Actions::get('new_password'), [], ['key' => $key]);
}];
