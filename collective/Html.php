<?php
namespace Collective;

/**
 * Makes HTML that is safe by itself: texts are escaped, only Html objects are taken as they are.
 *
 *     Html::p('Fish & ', Html::b('chips'), ['class' => 'menu'])   makes   <p class="menu">Fish &amp; <b>chips</b></p>
 *
 * Every element can be written like this. Arrays with names are attributes: true means without a value; null and false
 * leave one out. If an attribute is given twice, the later one counts. Other arrays are lists of contents, and so is
 * everything in an array with names that is HTML already.
 */
final class Html implements \Stringable {

    private const WITHOUT_CONTENTS = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
    private const ADDRESSES = ['href', 'src', 'action', 'formaction', 'poster', 'cite', 'data', 'xlink:href'];

    private function __construct(private readonly string $html) { }

    public function __toString(): string {
        return $this->html;
    }

    /** Takes over HTML that is known to be safe. */
    public static function raw(string|\Stringable|null $html): self {
        return $html instanceof self ? $html : new self((string) $html);
    }

    /** Puts contents one after the other, without an element around them. */
    public static function join(iterable $parts, string|self $between = ''): self {
        $html = [];
        foreach ($parts as $part) {
            $part = is_array($part) ? self::join($part, $between)->html : self::escape($part);
            if ($part !== '') { $html[] = $part; }
        }
        return new self(implode(self::escape($between), $html));
    }

    /** Makes an element whose name cannot be written as a function: Html::of('xg-player', …). */
    public static function of(string $name, mixed ...$parts): self {
        $attributes = [];
        $contents = $text = '';
        foreach ($parts as $part) { self::add($part, $attributes, $contents); }
        foreach ($attributes as $attribute => $value) { if ($value !== false) { $text .= self::attribute($attribute, $value); } }
        return new self("<$name$text>" . (in_array($name, self::WITHOUT_CONTENTS, true) ? '' : "$contents</$name>"));
    }

    public static function __callStatic(string $name, array $parts): self {
        return self::of($name, ...array_values($parts));
    }

    public function isEmpty(): bool {
        return trim($this->html) === '';
    }

    private static function add(mixed $part, array &$attributes, string &$contents): void {
        if (! is_array($part)) { $contents .= self::escape($part); return; }
        foreach ($part as $name => $value) {
            // Lists made from arrays with names keep the names. What is HTML cannot be meant as an attribute
            if (is_int($name) || $value instanceof self || is_array($value) && reset($value) instanceof self) { self::add($value, $attributes, $contents); }
            elseif ($value !== null) { $attributes[$name] = $value; }
        }
    }

    private static function attribute(string $name, mixed $value): string {
        if ($value === true) { return " $name"; }
        $value = is_array($value) ? implode(' ', array_filter($value)) : (string) $value;
        // Addresses that run scripts have no place in a page, whoever entered them
        if (in_array($name, self::ADDRESSES, true) && preg_match('/^[\s\x00-\x1f]*(javascript|vbscript|data(?!:image\/(?:png|jpeg|gif|webp|svg\+xml)[;,]))[\s\x00-\x1f]*:/i', $value)) { $value = '#'; }
        return " $name=\"" . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
    }

    private static function escape(mixed $part): string {
        if ($part instanceof self) { return $part->html; }
        if ($part === null || $part === false) { return ''; }
        return htmlspecialchars((string) $part, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
