<?php
namespace Collective;

/**
 * Returns a title for a thing, whatever it is: its own, or else the beginning of its text.
 *
 *     Thing::make('post', ['title' => 'Roses'])->headline()  →  'Roses'
 *     Thing::make('post', ['text' => '<p>Cut them back in <i>March</i>, please.</p>'])->headline(16)  →  'Cut them back…'
 *     Thing::make('photo')->headline()  →  'Photo'
 */
return function (Thing $thing, int $length = 80): string {
    if ($thing->title !== '') { return Text::excerpt(htmlspecialchars($thing->title, ENT_NOQUOTES), $length); }
    $text = Text::excerpt($thing->summary !== '' ? htmlspecialchars($thing->summary, ENT_NOQUOTES) : $thing->text, $length);
    return $text !== '' ? $text : t($thing->word()->title ?? 'Thing');
};
