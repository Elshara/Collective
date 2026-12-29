<?php
namespace Collective;

/** Pictures of everybody, as large as they deserve. */
return ['title' => 'Photos', 'icon' => 'image', 'group' => 'To show', 'order' => 220, 'about' => 'Pictures of everybody in a gallery, and the best ones of all as a slideshow',
    'steps' => static fn (): array => [
        'picture' => ['do' => 'shape',
            'why' => t('Whoever adds a picture wants to be quick: so it asks for the picture and a name, and for nothing else.'),
            'with' => ['title' => t('Picture'), 'parts' => ['new_picture'], 'display' => 'gallery', 'sort' => 'newest', 'does' => ['talk', 'reacts', 'sharing', 'saving']],
            'because' => ['display' => t('In a gallery, the pictures speak for themselves. It is offered because this format holds one.')],
            'also' => ['text' => t('what you have seen'), 'who' => 'member', 'like' => 'post']],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('A place where all pictures hang.'),
            'with' => ['title' => t('Photos'), 'text' => '<p>' . t('What have you seen? Show it to us.') . '</p>']],
        'button' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'add', 'adds' => '{picture}', 'style' => 'main', 'icon' => 'camera'],
            'why' => t('On a phone, this button leads straight to the camera or the pictures.'),
            'with' => ['title' => t('Add a picture')]],
        'best' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}'],
            'why' => t('The best ones come first, one after the other, as large as the page.'),
            'with' => ['title' => t('The best of them'), 'view' => ['kinds' => ['{picture}'], 'sort' => 'best', 'display' => 'slideshow', 'size' => 10]]],
        'all' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}'],
            'why' => t('Below them hangs everything, the newest first.'),
            'with' => ['title' => t('All pictures'), 'view' => ['kinds' => ['{picture}'], 'sort' => 'newest', 'display' => 'gallery', 'size' => 30]]],
        'link' => Example::link('idea:{page}'),
    ]];
