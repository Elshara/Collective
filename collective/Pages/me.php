<?php
namespace Collective;

return ['title' => 'Everything of mine', 'icon' => 'layout-dashboard', 'who' => ['member'], 'show' => static function (Page $page): Html {
    $person = Person::current();
    $page->isIndexed = false;
    $tab = is_string($page->query['tab'] ?? null) ? $page->query['tab'] : '';
    $page->tabs = ['/me' => [t('What I have made'), 'file-text'], '/me?tab=todo' => [t('To do'), 'list-checks'], '/me?tab=saved' => [t('Saved'), 'bookmark'], '/me?tab=liked' => [t('Liked'), 'heart'], '/me?tab=answers' => [t('My answers'), 'message-circle'], '/me?tab=people' => [t('People I follow'), 'users'], '/me?tab=built' => [t('Built by me'), 'blocks'], '/me?tab=history' => [t('History'), 'history']];
    $path = '/me' . ($tab === '' ? '' : "?tab=$tab");
    // In the conversation, "Manage" and "View" lead to each of these
    if ($isTalk = Talk::isOn()) {
        $page->title = $page->tabs[$path][0] ?? '';
        $page->tabs = [];
        $kinds = array_values(array_filter((array) ($chosen['kinds'] ?? $page->query['kinds'] ?? []), 'is_string'));
        if ($tab === '' && count($kinds) === 1 && ($kind = Kinds::find($kinds[0]))) { $page->title = t('Mine: {ideas}', ['ideas' => $kind->called('Section')]); }
        elseif ($tab === '' && ($page->query['states'] ?? []) === ['draft']) { $page->title = t('Not finished yet'); }
    }
    $chosen = array_diff_key($page->query, ['tab' => 0]);
    if ($tab === 'history') { return Html::section(['class' => 'card'], History::show(History::of(['person' => $person->id], 100, 100 * (max(1, (int) ($page->query['page'] ?? 1)) - 1)), true, true)); }
    $all = ['public', 'draft', 'scheduled', 'waiting', 'hidden', 'away', 'deleted'];
    $views = [
        '' => ['person' => $person->id, 'states' => $all, 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'state', 'published', 'views', 'reactions', 'replies', 'menu']],
        'todo' => $person->todo(['display' => 'list', 'displays' => ['list', 'table'], 'empty' => 'There is nothing that you have to do. What you want to help with stands here, and what you write down yourself.']),
        'saved' => ['where' => [['id', 'have', 'saves']], 'display' => 'list', 'bulk' => false, 'empty' => 'You have not saved anything yet.'], 'liked' => ['where' => [['id', 'have', 'likes']], 'display' => 'list', 'empty' => 'You have not liked anything yet.'],
        'answers' => ['kinds' => ['comment'], 'answers' => true, 'person' => $person->id, 'states' => $all, 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'state', 'published', 'reactions', 'menu']],
        'people' => ['kinds' => ['person'], 'ids' => Link::targets($person->id, 'follows') ?: [0], 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'active', 'followers', 'menu']],
        'built' => ['kinds' => array_keys(array_filter(Kinds::all(), static fn ($kind) => $kind->group === 'building')), 'person' => $person->id, 'states' => $all, 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'state', 'published', 'menu'], 'empty' => 'You have not built anything yet: buttons, automations, views, kinds of content.'],
    ];
    if (! isset($views[$tab])) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($isTalk && $tab === '') { $views['']['display'] = 'list'; }
    if ($tab === '' && ! $isTalk) {
        $states = Db::pairs('SELECT state, COUNT(*) FROM {idea} WHERE person = ? AND parent = 0 AND kind IN (' . Db::marks(array_keys(Kind::used())) . ') GROUP BY state', [$person->id, ...array_keys(Kind::used())]);
        $numbers = Html::div(['class' => 'numbers-row'], array_map(static fn ($state) => empty($states[$state]) && $state !== 'public' ? null : Html::a(Html::b(Text::number((int) ($states[$state] ?? 0))), Html::small(View::nameOf('state', $state)), ['class' => 'number-tile', 'href' => "/me?states%5B%5D=$state"]), $all));
        $page->buttons[] = Html::a(['href' => '/import', 'class' => 'button plain'], Icon::show('upload'), t('Import')); $page->buttons[] = Html::a(['href' => '/export', 'class' => 'button plain'], Icon::show('download'), t('Export'));
    }
    // What somebody writes down here is their own business, until they decide otherwise
    $next = $tab === 'todo' && Kind::isOn(Kinds::get('step')) ? Html::div(['class' => 'shelf'], Kind::quick(Kinds::get('step'), null, 'list', ['audience' => 'me']), Html::p(t('Only you can see what you add here. “More details” lets you choose somebody else, a day and a project.'), ['class' => 'muted small'])) : null;
    return Html::join([$numbers ?? null, $next, (new View($views[$tab] + ['size' => 30], $chosen, $path))->show()]);
}];
