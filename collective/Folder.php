<?php
namespace Collective;

/**
 * A folder of functions. Text::slug($title) runs the function in Text/slug.php, and $thing->save() the one in
 * Thing/save.php, with $thing as the first argument. A folder that extends another one has its functions as well.
 */
abstract class Folder {

    public static function __callStatic(string $name, array $arguments): mixed {
        return self::named($name)(...$arguments);
    }

    public function __call(string $name, array $arguments): mixed {
        return self::named($name)($this, ...$arguments);
    }

    /** Returns a function, to pass it on: array_map(Text::named('slug'), $titles). */
    final public static function named(string $name): \Closure {
        for ($class = static::class; $class && $class !== self::class; $class = get_parent_class($class)) {
            if ($function = Reader::find(substr($class, 11), $name)) { return $function; }
        }
        $folder = substr(static::class, 11);
        throw new \BadMethodCallException("There is no function $folder::$name. It would be in collective/$folder/$name.php");
    }
}
