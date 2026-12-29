<?php
namespace Collective;

/** A row with what one needs while writing. */
return ['title' => 'A toolbar for writing', 'icon' => 'pencil', 'group' => 'For yourself', 'order' => 620, 'about' => 'What you need most often in a row on every page: write, search, and what you have begun', 'ends' => 'bar',
    'steps' => static fn (): array => [
        'bar' => ['do' => 'publish', 'also' => ['kind' => 'toolbar', 'stands' => 'top', 'audience' => 'me'],
            'why' => t('Everything in the menus can stand in a row of your own. So what you do every day is one press away.'),
            'with' => ['title' => t('Writing'), 'entries' => [['what' => 'page:add'], ['what' => 'menu:file/open'], ['what' => 'page:search'], ['what' => 'do:undo?step=last']]],
            'because' => ['entries' => t('Write something, what you have begun, the search, and taking back what was done last. Alt with F10 leads to it.')]],
    ]];
