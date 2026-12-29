<?php
namespace Collective;

return ['title' => 'Everything of mine', 'icon' => 'layout-dashboard', 'door' => 5, 'who' => ['member'],
    'doors' => ['' => ['What I have made', 'file-text'], 'tab=todo' => ['To do', 'list-checks'], 'tab=saved' => ['Saved', 'bookmark'], 'tab=liked' => ['Liked', 'heart'], 'tab=answers' => ['My answers', 'message-circle'], 'tab=people' => ['People I follow', 'users'], 'tab=built' => ['Built by me', 'blocks'], 'tab=history' => ['What I have done', 'history'], 'tab=views' => ['How I see things', 'eye']],
    'show' => static function (Page $page): Html {
    $person = Person::current();
    $page->isIndexed = false;
    $tab = is_string($page->query['tab'] ?? null) ? $page->query['tab'] : '';
    $path = '/me' . ($tab === '' ? '' : "?tab=$tab");
    // "Manage" and "View" lead to each of these
    $page->title = t((string) ($page->word->doors[$tab === '' ? '' : "tab=$tab"][0] ?? ''));
    $kinds = array_values(array_filter((array) ($page->query['kinds'] ?? []), 'is_string'));
    if ($tab === '' && count($kinds) === 1 && ($kind = Kinds::find($kinds[0]))) { $page->title = t('Mine: {ideas}', ['ideas' => $kind->called('Section')]); }
    elseif ($tab === '' && ($page->query['states'] ?? []) === ['draft']) { $page->title = t('Not finished yet'); }
    $chosen = array_diff_key($page->query, ['tab' => 0]);
    if ($tab === 'views') {
        $page->title = t('How I see things');
        $own = View::own($person);
        return $own ? Html::section(['class' => 'card'], Html::ul(['class' => 'lines'], array_map(static fn ($one) => Html::li(['class' => 'line'], Html::div(['class' => 'grow'], Html::a($one[1], ['href' => $one[0], 'class' => 'title']), Html::div($one[2], ['class' => 'muted'])),
            Html::form(['method' => 'post', 'action' => '/do/forget_view', 'data-does' => 'act'], array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($one[3]), $one[3]), Html::button(t('Take it away'), ['class' => 'small-button', 'aria-label' => t('Take away: {what}', ['what' => $one[1]])]))), $own)))
            : Html::section(['class' => 'card empty'], Icon::show('eye'), Html::p(t('You see everything as it is usually shown. The line above each list lets you change that.')));
    }
    if ($tab === 'history') { return Html::section(['class' => 'card'], History::show(History::of(['person' => $person->id], 100, 100 * (max(1, (int) ($page->query['page'] ?? 1)) - 1)), true, true)); }
    $all = ['public', 'draft', 'scheduled', 'waiting', 'hidden', 'away', 'deleted'];
    $views = [
        '' => ['person' => $person->id, 'states' => $all, 'display' => 'list', 'bulk' => true, 'columns' => ['title', 'state', 'published', 'views', 'reactions', 'replies', 'menu']],
        'todo' => $person->todo(['display' => 'list', 'displays' => ['list', 'table'], 'empty' => 'There is nothing that you have to do. What you want to help with stands here, and what you write down yourself.']),
        'saved' => ['where' => [['id', 'have', 'saves']], 'display' => 'list', 'bulk' => false, 'empty' => 'You have not saved anything yet.'], 'liked' => ['where' => [['id', 'have', 'likes']], 'display' => 'list', 'empty' => 'You have not liked anything yet.'],
        'answers' => ['kinds' => ['comment'], 'answers' => true, 'person' => $person->id, 'states' => $all, 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'state', 'published', 'reactions', 'menu']],
        'people' => ['kinds' => ['person'], 'ids' => Link::targets($person->id, 'follows') ?: [0], 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'active', 'followers', 'menu']],
        'built' => ['kinds' => array_keys(array_filter(Kinds::all(), static fn ($kind) => $kind->group === 'building')), 'person' => $person->id, 'states' => $all, 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'state', 'published', 'menu'], 'empty' => 'You have not built anything yet: buttons, automations, views, kinds of content.'],
    ];
    if (! isset($views[$tab])) { throw new Problem(t('This page does not exist.'), '', 404); }
    // What somebody writes down here is their own business, until they decide otherwise
    if ($tab === 'todo' && Kind::isOn($step = Kinds::get('step'))) { $views['todo']['adds'] = Html::a(['href' => '/do/publish?kind=step&audience=me', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), $step->called('New')); }
    return (new View($views[$tab] + ['size' => 30], $chosen, $path))->show();
}];
