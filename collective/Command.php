<?php
namespace Collective;

/**
 * Something that is said in words instead of being clicked: "post --text=Hello", "photos --tags=roses", "like 17". It uses
 * the same actions, lists and pages as the buttons, with the same rights, the same messages and the same history.
 */
final class Command extends Folder {

    /** What it is about: an action, a kind, a page, or an idea */
    public string $word = '';

    /** What was said without a name: ideas, the kind of something new, or its text */
    public array $about = [];

    /** Answers to the questions of an action, or choices for a list: name => value */
    public array $values = [];

    /** The action, and the numbers of the ideas with which it is done, as soon as the words are understood; see action.php */
    public ?Word $action = null;
    public array $ideas = [];

    /** The form in which the answer is wanted: json, csv, numbers ...; empty: for people */
    public string $form = '';

    /** The name of whoever says it, if it is somebody else than usual */
    public string $person = '';

    /** The way by which it came; the history says so */
    public string $via = 'terminal';
}
