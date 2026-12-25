<?php
namespace Collective;

/**
 * Shows an icon. Give it a title if there are no words next to it.
 *
 *     (string) Icon::show('heart')  →  '<svg class="icon" aria-hidden="true"><use href="' . Look::file('icons.svg') . '#heart"></use></svg>'
 *     str_contains(Icon::show('heart', 'Liked'), 'role="img" aria-label="Liked"')  →  true
 */
return function (?string $name, string $title = ''): Html {
    return Html::svg(['class' => 'icon'] + ($title === '' ? ['aria-hidden' => 'true'] : ['role' => 'img', 'aria-label' => $title]), Html::use(['href' => Look::file('icons.svg') . '#' . ($name ?: 'box')]));
};
