<?php
namespace Collective;

/**
 * One word: the kind "post", the field "date", the action "move". $word->icon returns a fact, and $word->show(…) runs the
 * function in show.php of its folder. What a word does not say itself comes from the word it is "like", and in the end
 * from the word "any" of the same folder.
 */
final class Word {

    public function __construct(public readonly string $folder, public readonly string $name, public readonly array $facts) { }

    /** Returns a fact, or null. */
    public function __get(string $fact): mixed {
        return $this->facts[$fact] ?? $this->base()?->__get($fact);
    }

    public function __isset(string $fact): bool {
        return $this->__get($fact) !== null;
    }

    /** Runs one of the word's functions. */
    public function __call(string $part, array $arguments): mixed {
        $function = $this->part($part) ?? throw new \BadMethodCallException("$this->folder/$this->name has no function $part");
        return $function(...$arguments);
    }

    /**
     * Returns how it is called, in the form that a sentence needs: $kind->called('many') is "photos", $kind->called('New')
     * is "New photo". With an idea, as it is called there: to reply is to answer, if it is a question.
     */
    public function called(string $form = 'one', array $values = [], ?Idea $about = null): string {
        return Name::of($this, $form, $values, $about);
    }

    /** Returns whether the word has a function. */
    public function can(string $part): bool {
        return $this->part($part) !== null;
    }

    /** Returns one of the word's functions, or null. */
    public function part(string $part): ?\Closure {
        if (($this->facts[$part] ?? null) instanceof \Closure) { return $this->facts[$part]; }
        return Reader::find("$this->folder/$this->name", $part) ?? $this->base()?->part($part);
    }

    /** Returns whether this is the given word, or like it. */
    public function is(string $name): bool {
        return $this->name === $name || $name !== 'any' && (bool) $this->base()?->is($name);
    }

    /** Returns its name and those of the words that it is like: an own kind "tasting" that works like an event is both. */
    public function names(): array {
        return $this->name === 'any' ? [] : [$this->name, ...$this->base()?->names() ?? []];
    }

    /** Returns the word that this one is based on. */
    private function base(): ?Word {
        if ($this->name === 'any') { return null; }
        $words = __NAMESPACE__ . '\\' . $this->folder;
        return $words::find($this->facts['like'] ?? 'any');
    }
}
