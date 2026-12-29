<?php
namespace Collective;

/** What takes place, when and where, and who comes. */
return ['title' => 'Events', 'icon' => 'calendar', 'group' => 'To meet', 'order' => 310, 'about' => 'What takes place, when and where, who comes, and a calendar',
    'steps' => static fn (): array => [
        'meeting' => ['do' => 'shape',
            'why' => t('An event has a time, and people say whether they come. Both comes along when a format works like an event.'),
            'with' => ['title' => t('Meeting'), 'parts' => ['new_span', 'new_spot', 'text'], 'display' => 'agenda', 'sort' => 'upcoming', 'does' => ['talk', 'saving'], 'like' => 'event'],
            'because' => [
                'parts' => t('When, where, and what it is about: more is not needed to decide whether one comes.'),
                'sort' => t('What comes next stands first, and what is over goes by itself.'),
                'like' => t('This brings along the button with which people say that they come, and the reminder before it begins.')],
            'also' => ['text' => t('a time at which people come together'), 'who' => 'member']],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('One page for everything that takes place.'),
            'with' => ['title' => t('Events'), 'text' => '<p>' . t('What comes up, and who comes.') . '</p>']],
        'button' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'add', 'adds' => '{meeting}', 'style' => 'main', 'icon' => 'plus'],
            'why' => t('Everybody can invite others, not only you.'),
            'with' => ['title' => t('Invite to something')]],
        'next' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'half'],
            'why' => t('A list, one day after the other: it is quick to read, also by ear.'),
            'with' => ['title' => t('What comes next'), 'view' => ['kinds' => ['{meeting}'], 'sort' => 'upcoming', 'display' => 'agenda', 'size' => 10]]],
        'month' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'half'],
            'why' => t('The same events as a calendar, for those who think in weeks.'),
            'with' => ['title' => t('The month'), 'view' => ['kinds' => ['{meeting}'], 'sort' => 'upcoming', 'display' => 'calendar']],
            'because' => ['view' => t('One list, two looks: nothing has to be entered twice.')]],
        'link' => Example::link('idea:{page}'),
    ]];
