<?php
namespace Collective;

/**
 * Finds ideas. Everything that shows a list uses it: pages, the feed, the manager, automations, the API.
 *
 * What to find is described by an array, a "view":
 *
 *     kinds     kinds of ideas, or empty for all kinds of content
 *     words     search words
 *     where     conditions, see Condition
 *     place     number of the idea in which they are; with "deep", also what is in its albums, folders and so on
 *     in        number of an idea: what is in it, and what it only points to, such as the ideas in a collection
 *     loose     leaves out what is only a part of something: photos in an album, an album attached to a post
 *     wall      number of a person: what this person has made, and what others have put on their page
 *     person    number of the author
 *     parent    number of what is answered; without it, answers are left out unless "answers" is set
 *     states    states of the ideas, only for those who look after them
 *     sort      a measure, or "field:price"; "turn" turns the order around
 *     group     a field by whose values the list is divided
 *     display   how it looks; size: how many at a time
 */
final class Find extends Folder {

    public array $view;

    /** @param Person|null $person  for whom to look: only what this person may see is found */
    public function __construct(array $view = [], public ?Person $person = null) {
        $this->view = $view;
        $this->person ??= Person::current();
    }

    /** Makes a list of one kind of ideas, or of several. */
    public static function kind(string|array $kinds, array $view = [], ?Person $person = null): self {
        return new self(['kinds' => (array) $kinds] + $view, $person);
    }
}
