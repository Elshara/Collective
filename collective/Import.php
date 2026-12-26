<?php
namespace Collective;

/**
 * Something that is taken over from elsewhere: a file or an address on the web, what was found in it, what the person has
 * chosen, and how far the work has come. The words in Formats/ with the function "read" give one record after the other:
 *
 *     id, url          how the old place calls it, and its address there
 *     kind             one of our kinds; or "repeat" (somebody else's, only passed on), "answer" (to somebody elsewhere),
 *                      "letter" (private, never taken over). They are left out unless the person wants them. Besides, a copy
 *                      made by this network has "profile" (what the person who imports has written about themselves), "link"
 *                      (source, relation, target, value, number, data) and "settings" (values)
 *     title, summary, tags, language, name, state, audience
 *     text, format     html (default), markdown, bbcode, plain, or "guess"
 *     base             the folder in the archive from which relative addresses in the text count
 *     person           name, title, email, url, isMe
 *     created, published, changed      seconds since 1970
 *     about, root      the id of what it answers, and of what all answers stand under, for comments
 *     place            the space it was in: id, title; or a name
 *     inside           the id of the album or course it is in
 *     cover, files     [source (a name in the archive or an address on the web) or data, name, alt, as, field]
 *     holds            the ids of what is in an album or a collection
 *     values           name of a field => value
 *     more             what no form asks for: pinned, locked, position, rules … (Export::OF_THINGS, Export::OF_PEOPLE)
 *     was              more addresses under which it could be found
 *
 * All of them are first written into a private folder, one in each line (unpack). Then things are made of them (build),
 * comments find what they are about and albums their photos (join), and links between the texts lead to the new pages
 * (connect). The work is done in slices, by the page that is open or by the jobs, and goes on after an interruption.
 */
final class Import extends Work {

    /** Stands in a text for the address of something that is not there yet. See connect.php */
    const WAS = 'https://was.invalid/';

    /** What is done one after the other; each is a function */
    const PASSES = ['unpack', 'build', 'join', 'connect'];

    /** The archive, once it has been opened */
    public ?Archive $archive = null;

    /** Where the files in it are: the last part of each name in small letters => names */
    public ?array $places = null;

    /** Files that have been taken over already: address => what a field remembers, or null if that did not work */
    public ?array $taken = null;

    /** Files of the record at hand that its text shows: how the text calls them => true */
    public array $shown = [];

    /** People who have written something: how they are known => Person, or null if their things are left out */
    public array $writers = [];

    /** Things whose numbers have to be counted anew: id => true */
    public array $touched = [];
}
