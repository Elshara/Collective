<?php
namespace Collective;

/**
 * Puts what they stand for in the place of names in double braces.
 *
 *     Markup::filled('<p>Hello {{reader}}, {{nothing}}</p>')  →  '<p>Hello you, {{nothing}}</p>'
 */
return fn (string $html, ?Thing $thing = null): string => ! str_contains($html, '{{') ? $html : preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', static fn ($match) => ($one = Placeholders::find($match[1])) ? htmlspecialchars((string) (is_string($one->value) ? $one->value : $one->value($thing))) : $match[0], $html);
