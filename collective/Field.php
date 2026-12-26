<?php
namespace Collective;

/**
 * A field of a kind of things or of a form: "Title", "Price", "Taken on". Its type is a word in Fields/, which knows how
 * the field is filled in, checked and shown. $field->required returns a fact; $field->show($value) runs the function
 * show of the type.
 */
final class Field extends Folder {

    public function __construct(public readonly string $name, public readonly array $facts) { }

    public function __get(string $fact): mixed {
        // "inner" says of a type that builders do not offer it; that says nothing about the field
        return $this->facts[$fact] ?? ($fact === 'inner' ? null : $this->type()->$fact);
    }

    public function __isset(string $fact): bool {
        return $this->__get($fact) !== null;
    }

    public function __call(string $name, array $arguments): mixed {
        $function = $this->type()->part($name) ?? self::named($name);
        return $function($this, ...$arguments);
    }

    /** Returns the word for the type of the field. */
    public function type(): Word {
        return Fields::find((string) ($this->facts['type'] ?? 'line')) ?? Fields::get('line');
    }
}
