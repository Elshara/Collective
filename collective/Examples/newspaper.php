<?php
namespace Collective;

/** The look of printed paper. */
return ['title' => 'Like a newspaper', 'icon' => 'newspaper', 'group' => 'The look', 'order' => 710, 'about' => 'Letters as in print, hardly any round corners, a dark red on warm paper', 'ends' => 'look',
    'steps' => static fn (): array => [
        'look' => ['do' => 'set_look', 'title' => t('The look of a newspaper'),
            'why' => t('A look is made of a few values: colours, letters, and how round everything is.'),
            'with' => ['theme' => 'paper', 'accent' => '#8a1c1c', 'hue' => '#b08d57', 'font' => 'serif', 'head_font' => 'serif', 'round' => 0],
            'because' => [
                'accent' => t('A dark red as in old mastheads. Whether it can be read well on light and on dark is made sure by itself.'),
                'hue' => t('A little yellow in the background, and the page looks like paper.'),
                'font' => t('Letters with little feet lead the eye along a line. That is why newspapers have them.'),
                'round' => t('Paper has corners.')]],
    ]];
