<?php
namespace Collective;

/** What people see who do not know this place yet. */
return ['title' => 'A page for visitors', 'icon' => 'door-open', 'group' => 'To introduce yourselves', 'order' => 510, 'about' => 'The first page that people see: what this is, a button with which they join, and what is new',
    'steps' => static fn (): array => [
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('Whoever comes for the first time decides within seconds whether to stay. So the first sentence says what this is.'),
            'with' => ['title' => t('Welcome'), 'text' => '<p class="lead">' . t('Say in one sentence what people find here, and for whom it is.') . '</p>'],
            'because' => ['text' => t('Write as you would say it to a friend. This sentence is also what search engines show.')]],
        'join' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'open', 'opens' => 'page:sign_up', 'style' => 'main', 'icon' => 'user-plus'],
            'why' => t('The one thing that visitors shall do. It stands out, and only those see it who have no account.'),
            'with' => ['title' => t('Join us')]],
        'about' => ['do' => 'publish', 'also' => ['kind' => 'text', 'place' => '{page}', 'width' => 'half'],
            'why' => t('Beside each other stand what one can do here, and what goes on.'),
            'with' => ['text' => '<h2>' . t('What you can do here') . '</h2><ul><li>' . t('The first thing') . '</li><li>' . t('The second thing') . '</li><li>' . t('The third thing') . '</li></ul>']],
        'new' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'half'],
            'why' => t('Nothing says more about a place than what happens in it. Visitors see only what is open to everybody.'),
            'with' => ['title' => t('What is new'), 'view' => ['sort' => 'newest', 'display' => 'list', 'size' => 5]]],
        'first' => ['do' => 'start_with', 'about' => '{page}', 'title' => t('Show it first'),
            'why' => t('Now it becomes the page that everybody sees first.'),
            'with' => ['for' => 'everyone']],
    ]];
