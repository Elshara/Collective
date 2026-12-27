<?php
namespace Collective;

/**
 * Shows a text that people take along to another program, with a button for copying it. Without scripts, it can be marked.
 *
 *     $html = (string) Api::copied('like 17', 'The command', 'Copy the command');
 *     [str_contains($html, '<code>like 17</code>'), str_contains($html, 'data-text="like 17"'), str_contains($html, 'aria-label="The command"')]  →  [true, true, true]
 */
return function (string $text, string $title, string $button): Html {
    return Html::div(['class' => 'copied'], Html::pre(['tabindex' => 0, 'role' => 'group', 'aria-label' => $title], Html::code($text)),
        Html::button(['type' => 'button', 'class' => 'small-button', 'data-does' => 'copy', 'data-text' => $text, 'data-only' => 'with-script', 'hidden' => true, 'aria-label' => $button], Icon::show('copy'), t('Copy')));
};
