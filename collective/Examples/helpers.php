<?php
namespace Collective;

/** What people can do, on their profiles, and a page that finds the right one. */
return ['title' => 'Who can help with what', 'icon' => 'hand-heart', 'group' => 'To meet', 'order' => 320, 'about' => 'A question on every profile, and a page on which people find each other by the answers',
    'steps' => static fn (): array => [
        'can' => ['do' => 'shape_question', 'also' => ['kind' => 'person'],
            'why' => t('Profiles are a format like any other. So they can ask whatever matters here.'),
            'with' => ['type' => 'choices', 'ask' => t('What can you help with?'), 'options' => implode("\n", [t('Repairing'), t('Computers'), t('Cooking'), t('Garden'), t('Languages'), t('Listening')])],
            'because' => ['type' => t('With several answers, somebody can be good at more than one thing.'), 'options' => t('Take what fits your people. These are only a beginning.')]],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('Whoever needs help looks here.'),
            'with' => ['title' => t('Who can help'), 'text' => '<p>' . t('Everybody can do something. Say on your profile what you can do, and you stand here as well.') . '</p>']],
        'button' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'open', 'opens' => 'own', 'style' => 'main', 'icon' => 'user'],
            'why' => t('A button can also lead somewhere. This one leads everybody to their own page, where the question waits.'),
            'with' => ['title' => t('Say what you can do')]],
        'people' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}'],
            'why' => t('A list can show people as well as contents.'),
            'with' => ['title' => t('They can help'), 'view' => ['kinds' => ['person'], 'where' => [['{can}', 'filled']], 'group' => '{can}', 'sort' => 'active', 'display' => 'people']],
            'because' => ['view' => t('Only those who have answered the question stand here, below what they can do.')]],
        'link' => Example::link('idea:{page}'),
    ]];
