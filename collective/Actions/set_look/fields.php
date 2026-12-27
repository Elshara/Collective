<?php
namespace Collective;

/**
 * Asks how the network looks. For a person or a space, it is only about colours and letters.
 *
 *     isset((Actions::get('set_look')->part('fields'))([], [])['css'])  →  true
 *     isset((Actions::get('set_look')->part('fields'))([ada()], [])['css'])  →  false
 */
return function (array $ideas, array $values): array {
    $fonts = ['' => 'As the look has them', 'system' => 'Simple', 'serif' => 'Like in a book', 'rounded' => 'Round', 'humanist' => 'Friendly', 'typewriter' => 'Like on a typewriter', 'easy' => 'Easy to tell apart'];
    return ['theme' => ['type' => 'theme', 'title' => 'Look', 'ask' => 'Which look do you like?', 'default' => 'garden', 'order' => 1],
        'accent' => ['type' => 'colour', 'title' => 'Colour of buttons and links', 'ask' => 'Which colour do buttons and links have?', 'help' => 'Leave it empty to use the colours of the look', 'order' => 2, 'group' => 'Own colours and letters'],
        'accent_dark' => ['type' => 'colour', 'title' => 'The same colour when it is dark', 'ask' => 'And which one when it is dark?', 'order' => 3, 'group' => 'Own colours and letters'],
        'hue' => ['type' => 'colour', 'title' => 'Tint of the background', 'ask' => 'Which tint does the background have?', 'order' => 4, 'group' => 'Own colours and letters'],
        'font' => ['type' => 'choice', 'title' => 'Letters', 'ask' => 'Which letters do you like?', 'options' => $fonts, 'default' => '', 'order' => 5, 'group' => 'Own colours and letters'],
        'head_font' => ['type' => 'choice', 'title' => 'Letters of titles', 'ask' => 'Which letters do titles have?', 'options' => $fonts, 'default' => '', 'order' => 6, 'group' => 'Own colours and letters'],
        'round' => ['type' => 'slider', 'title' => 'How round are the corners?', 'least' => 0, 'most' => 28, 'order' => 7, 'group' => 'Own colours and letters'],
    ] + ($ideas ? [] : ['tone' => ['type' => 'choice', 'title' => 'Light or dark', 'ask' => 'Light or dark?', 'options' => ['auto' => 'As on the device of each person', 'light' => 'Light', 'dark' => 'Dark'], 'default' => 'auto', 'order' => 8, 'group' => 'Own colours and letters'],
        'css' => ['type' => 'code', 'title' => 'Own rules (CSS)', 'ask' => 'Which rules of your own?', 'help' => 'For people who know style sheets. They come after all others.', 'language' => 'css', 'most' => 50000, 'order' => 20, 'group' => 'Own rules']]);
};
