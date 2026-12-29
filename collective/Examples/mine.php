<?php
namespace Collective;

/** What everybody can do for themselves: a list that begins with those whom one follows. */
return ['title' => 'A first page of your own', 'icon' => 'home', 'group' => 'For yourself', 'order' => 610, 'about' => 'What the people whom you follow have added, as the page that you see first', 'ends' => 'list',
    'steps' => static fn (): array => [
        'list' => ['do' => 'publish', 'also' => ['kind' => 'view', 'audience' => 'me'],
            'why' => t('A list of your own shows what matters to you, and nobody else sees it.'),
            'with' => ['title' => t('From my people'), 'view' => ['where' => [['person', 'followed']], 'sort' => 'newest', 'display' => 'feed']],
            'because' => ['view' => t('Only from people whom you follow, the newest first. No formula decides what you see.')]],
        'first' => ['do' => 'start_with', 'about' => '{list}', 'title' => t('Show it first'),
            'why' => t('From now on, you begin here. For everybody else, nothing changes.'),
            'with' => ['for' => 'me']],
    ]];
