<?php
namespace Collective;

/** The first page that most websites have. */
return ['title' => 'About us', 'icon' => 'info', 'group' => 'To introduce yourselves', 'order' => 520, 'about' => 'A page that says who you are and what this place is for',
    'steps' => static fn (): array => [
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('A page holds whatever you put on it. This one begins with a text; lists, buttons and more texts can follow at any time.'),
            'with' => ['title' => t('About us'), 'text' => '<h2>' . t('Who we are') . '</h2><p>' . t('Say in two or three sentences who has made this place, and for whom.') . '</p><h2>' . t('What you find here') . '</h2><p>' . t('Name what people can do here, the most important thing first.') . '</p>'],
            'because' => ['text' => t('Two headings and a few words are enough to begin with. Headings help people who listen to a page, and search engines.')]],
        'link' => Example::link('idea:{page}'),
    ]];
