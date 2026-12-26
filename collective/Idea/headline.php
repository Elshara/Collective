<?php
namespace Collective;

/**
 * Returns a title for an idea, whatever it is: its own, or else the beginning of its text.
 *
 *     Idea::make('post', ['title' => 'Roses'])->headline()  →  'Roses'
 *     Idea::make('post', ['text' => '<p>Cut them back in <i>March</i>, please.</p>'])->headline(16)  →  'Cut them back…'
 *     Idea::make('photo')->headline()  →  'Photo'
 */
return function (Idea $idea, int $length = 80): string {
    if ($idea->title !== '') { return Text::excerpt(htmlspecialchars($idea->title, ENT_NOQUOTES), $length); }
    $text = Text::excerpt($idea->summary !== '' ? htmlspecialchars($idea->summary, ENT_NOQUOTES) : $idea->text, $length);
    return $text !== '' ? $text : t($idea->word()->title ?? 'Idea');
};
