<?php
namespace Collective;

/** Returns a page of the book as XHTML. */
return static function (string $title, string $body, string $language): string {
    $safe = static fn (string $text) => htmlspecialchars($text, ENT_XML1 | ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<!DOCTYPE html>' . "\n" . '<html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops" xml:lang="' . $safe($language) . '" lang="' . $safe($language) . '"><head><meta charset="utf-8"/><title>' . $safe($title) . '</title><link rel="stylesheet" type="text/css" href="style.css"/></head><body>' . $body . "</body></html>\n";
};
