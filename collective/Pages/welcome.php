<?php
namespace Collective;

/** After joining: a few questions about oneself, then spaces and people that may fit, as long as there are any. */
return ['title' => 'Welcome', 'frame' => 'alone', 'who' => ['member'], 'show' => static function (Page $page): ?Html {
    $page->isIndexed = false;
    $person = Person::current();
    $step = (int) ($page->query['step'] ?? 1);
    // Only what whoever builds the network wants to know
    if ($step < 2 && Actions::get('introduce')->fields([], [])) {
        $page->title = t('A little about you');
        $tags = is_string($page->query['tags'] ?? null) ? ['tags' => Text::tags($page->query['tags']) ?: [mb_substr($page->query['tags'], 0, 60)]] : [];
        return Html::join([Html::p(t('So that the others know who is there. You can change all of it at any time.')), Action::form(Actions::get('introduce'), [], $tags)]);
    }
    foreach ([2 => ['Spaces for you', static fn () => Suggest::spaces($person, 9)], 3 => ['People you may like', static fn () => Suggest::people($person, 12)]] as $n => [$title, $suggest]) {
        if ($n < $step || ! ($found = $suggest())) { continue; }
        $page->title = t($title);
        return Html::join([Html::div(['class' => 'cards'], array_map(static fn ($id) => Idea::portrait(Idea::get($id)), array_keys($found))), Html::p(Html::a(t('Next'), ['href' => $n < 3 ? '/welcome?step=' . ($n + 1) : '/', 'class' => 'button main-button']), ['class' => 'buttons'])]);
    }
    return $page->go('/');
}];
