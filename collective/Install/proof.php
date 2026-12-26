<?php
namespace Collective;

/**
 * Returns the facts of the field for the code that shows that a website belongs to somebody.
 *
 *     $facts = Install::proof('These files were uploaded a while ago.');
 *     [$facts['required'], str_starts_with($facts['help'], 'These files were uploaded a while ago. To show'), str_contains($facts['help'], '/install-code.php”')]  →  [true, true, true]
 */
return function (string $why = ''): array {
    $file = basename(dirname(Install::codePath())) . '/' . basename(Install::codePath());
    return ['title' => 'Code from the file', 'help' => trim(t($why) . ' ' . t('To show that the website is yours, open “{file}” in the file manager of your host, and copy the code.', ['file' => $file])), 'required' => true, 'most' => 20, 'fills' => 'off', 'order' => 30];
};
