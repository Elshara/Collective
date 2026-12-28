<?php
namespace Collective;

/**
 * Says in a few words what a format is: what its maker has written about it, or else what it holds. What the one that it is like says
 * about itself does not count.
 *
 *     Kind::about(Kinds::get('photo'))  →  'A picture with a few words'
 *     $make = static fn ($values) => Action::run('shape', null, $values + ['_form' => '1', 'display' => 'cards', 'sort' => 'newest', 'like' => 'post', 'who' => 'member', 'sees' => 'each'], olivia())->isGood();
 *     [$make(['title' => 'Seedling', 'parts' => ['new_picture', 'new_spot']]), Kind::about(Kinds::get('seedling'))]  →  [true, 'A picture and a place']
 *     [$make(['title' => 'Bare', 'parts' => []]), Kind::about(Kinds::get('bare'))]  →  [true, 'Only a name']
 *     [$make(['title' => 'Outing', 'parts' => ['text'], 'text' => 'Days out together']), Kind::about(Kinds::get('outing'))]  →  [true, 'Days out together']
 */
return function (Word $kind, int $most = 70): string {
    if (isset($kind->facts['about'])) { return Text::excerpt(htmlspecialchars(t((string) $kind->facts['about'])), $most); }
    [$options, $has] = Kind::parts($kind);
    $says = Text::together(array_values(array_intersect_key($options, array_diff_key(array_flip($has), ['tags' => 0, 'warning' => 0]))));
    return $says === '' ? t('Only a name') : Text::excerpt(htmlspecialchars(mb_strtoupper(mb_substr($says, 0, 1)) . mb_substr($says, 1)), $most);
};
