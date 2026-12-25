<?php
/**
 * Starts the part of Collective that reads like a language: see docs/ARCHITECTURE.md.
 */
namespace Collective;

const ROOT = __DIR__;

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Collective\\', 11) !== 0) { return; }
    $name = substr($class, 11);
    if (is_file($file = ROOT . "/$name.php")) { require_once $file; }
    elseif (class_exists("Collective_$name")) { class_alias("Collective_$name", $class); } // the runtime: Db, Http, Settings, Session …
});

/** Returns a text in the language of the person who looks at it. Short for Text::of(). */
function t(string $text, array $values = []): string {
    return Text::of($text, $values);
}
