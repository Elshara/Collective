<?php
namespace Collective;

/** Dark, calm, and round. */
return ['title' => 'Dark and quiet', 'icon' => 'moon', 'group' => 'The look', 'order' => 720, 'about' => 'A dark background for everybody, soft corners, and one light colour', 'ends' => 'look',
    'steps' => static fn (): array => [
        'look' => ['do' => 'set_look', 'title' => t('A dark and quiet look'),
            'why' => t('Dark pages are easy on the eyes in the evening, and pictures shine on them.'),
            'with' => ['theme' => 'midnight', 'tone' => 'dark', 'accent_dark' => '#9ad0c2', 'font' => 'system', 'round' => 18],
            'because' => [
                'tone' => t('Otherwise the device of each person decides whether it is light or dark. Each person can still choose for themselves.'),
                'accent_dark' => t('One light colour is enough: whatever can be pressed has it.'),
                'round' => t('Round corners look soft.')]],
    ]];
