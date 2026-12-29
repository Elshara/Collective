<?php
namespace Collective;

/**
 * Somebody who uses the network, or somebody from another network. A person is an idea, so everything that works for
 * ideas works for people: they have pages, can be found, followed, tagged and sorted.
 *
 * A guest is a person whose number is 0.
 */
final class Person extends Idea {

    private static ?Person $current = null;
    private static array $roles = [];
    private static ?\WeakMap $new = null;

    /**
     * Returns the person who is using the network now. Another one can be given for work that is done for somebody, and for
     * tests; false forgets the person.
     */
    public static function current(Person|false|null $person = null): Person {
        if ($person === false) { self::$current = null; self::$roles = []; }
        elseif ($person) { self::$current = $person; }
        if (self::$current === null) {
            $name = Config::installed() && $person !== false ? Session::screenName() : null;
            $found = $name === null ? null : Person::of($name);
            if ($person === false) { return $found ?? Person::guest(); }
            self::$current = $found ?? Person::guest();
        }
        return self::$current;
    }

    /** Returns somebody who is not signed in. */
    public static function guest(): Person {
        return new Person(['kind' => 'person', 'title' => t('Guest')]);
    }

    /** Returns somebody who has just joined: a member whom nobody knows yet. Tells what a visitor could do after joining. */
    public static function newcomer(): Person {
        return new Person(['id' => -1, 'kind' => 'person', 'name' => '-', 'state' => 'public', 'title' => t('Guest')]);
    }

    /** Remembers the roles of people for the rest of the request; see Person/roles.php. Those about something new are gone together with it. */
    public static function rememberedRoles(string $key, ?array $roles = null, ?Idea $new = null): ?array {
        if (! $new) {
            if ($roles !== null) { self::$roles[$key] = $roles; }
            return self::$roles[$key] ?? null;
        }
        self::$new ??= new \WeakMap();
        if ($roles !== null) { self::$new[$new] = [$key => $roles] + (self::$new[$new] ?? []); }
        return self::$new[$new][$key] ?? null;
    }

    /** Forgets the roles, after a connection between ideas has changed. */
    public static function forgetRoles(): void {
        self::$roles = [];
        self::$new = null;
    }
}
