<?php
namespace Collective;

return ['title' => 'Welcome', 'frame' => 'alone', 'who' => ['member'], 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $person = Person::current();
    $step = (int) ($page->query['step'] ?? 1);
    $next = static fn (int $n, string $title) => Html::p(Html::a($title, ['href' => $n > 3 ? '/' : "/welcome?step=$n", 'class' => 'button' . ($n === 4 ? ' main-button' : ' plain')]), ['class' => 'buttons']);
    $page->about = t('Step {n} of 3', ['n' => min(3, max(1, $step))]);
    if ($step === 2) {
        $page->title = t('Spaces for you');
        $found = Suggest::spaces($person, 9);
        return Html::join([$found ? Html::div(['class' => 'cards'], array_map(static fn ($id) => Idea::portrait(Idea::get($id)), array_keys($found))) : Html::section(['class' => 'card empty'], Icon::show('users'), Html::p(t('There are no spaces yet. Make the first one!')), Html::a(t('New space'), ['href' => '/do/publish?kind=space', 'class' => 'button'])), $next(3, t('Go on'))]);
    }
    if ($step >= 3) {
        $page->title = t('People you may like');
        $found = Suggest::people($person, 12);
        return Html::join([$found ? Html::div(['class' => 'cards'], array_map(static fn ($id) => Idea::portrait(Idea::get($id)), array_keys($found))) : Html::section(['class' => 'card empty'], Icon::show('user'), Html::p(t('You are one of the first. Invite others!')), Html::a(t('Invite'), ['href' => '/do/invite_friends', 'class' => 'button'])), $next(4, t('Done'))]);
    }
    $page->title = t('Welcome, {name}', ['name' => $person->title]);
    return Html::join([Html::p(t('Tell the others a little about yourself. All of it is up to you, and you can change it at any time.')), Action::form(Actions::get('introduce'), [], is_string($page->query['tags'] ?? null) ? ['tags' => Text::tags($page->query['tags']) ?: [mb_substr($page->query['tags'], 0, 60)]] : [], [], ['more' => Html::a(t('Later'), ['href' => '/welcome?step=2', 'class' => 'button plain'])])]);
}];
