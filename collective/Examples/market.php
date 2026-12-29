<?php
namespace Collective;

/** Things that change hands: with a price, and gone from the list as soon as they are sold. */
return ['title' => 'Small ads', 'icon' => 'tag', 'group' => 'To collect', 'order' => 420, 'about' => 'What people sell or give away, with a price and a picture, and gone from the list as soon as it is sold',
    'steps' => static fn (): array => [
        'offer' => ['do' => 'shape',
            'why' => t('Whoever looks for something wants to see it, know what it costs, and where it is.'),
            'with' => ['title' => t('Offer'), 'parts' => ['new_picture', 'new_money', 'text', 'new_spot'], 'display' => 'cards', 'sort' => 'newest', 'does' => ['talk', 'saving']],
            'because' => ['parts' => t('A price is a kind of answer of its own: it knows its currency, and lists can be sorted by it.')],
            'also' => ['text' => t('something that needs a new home'), 'who' => 'member', 'like' => 'post']],
        'sold' => ['do' => 'shape_question', 'also' => ['kind' => '{offer}'],
            'why' => t('This value decides whether it still stands in the list.'),
            'with' => ['type' => 'yes', 'ask' => t('Is it sold?')]],
        'gone' => ['do' => 'publish', 'also' => ['kind' => 'action', 'kinds' => ['{offer}'], 'does' => 'set', 'sets' => '{sold}', 'lends' => ''],
            'why' => t('With this button, the seller says it with one press. Nobody else sees it, apart from those who look after the network.'),
            'with' => ['title' => t('It is sold'), 'after' => t('Sold')]],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('The market place.'),
            'with' => ['title' => t('Small ads'), 'text' => '<p>' . t('What one does not need any more is just what somebody else is looking for.') . '</p>']],
        'button' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'add', 'adds' => '{offer}', 'style' => 'main', 'icon' => 'plus'],
            'why' => t('One press to the questions about it.'),
            'with' => ['title' => t('Offer something')]],
        'list' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}'],
            'why' => t('Only what can still be had stands here. As soon as somebody has pressed “It is sold”, it goes by itself.'),
            'with' => ['title' => t('What there is'), 'view' => ['kinds' => ['{offer}'], 'where' => [['{sold}', 'no']], 'sort' => 'newest', 'display' => 'cards']]],
        'link' => Example::link('idea:{page}'),
    ]];
