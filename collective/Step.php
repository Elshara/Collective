<?php
namespace Collective;

/**
 * A step that somebody takes: an action, with everything that changes while it runs. What has been made, which values ideas
 * had before and how they were connected is noted here, and goes into the history. So the whole step can be taken back, no
 * matter how many ideas it concerned, and no action has to think of it.
 */
final class Step extends Folder {

    /** So much can be noted. What changes more than that cannot be taken back as a whole */
    const MOST = 1000;

    /** The steps that are being taken at this moment. An action can do others in turn: then the outer one notes it as well */
    public static array $open = [];

    /** Ideas that have been made: number => true */
    public array $made = [];

    /** Ideas as they were before: number => values */
    public array $ideas = [];

    /** Connections as they were before: "source relation target" => [source, relation, target, row or null] */
    public array $links = [];

    /** Whether there was more than can be noted */
    public bool $isTooLong = false;
}
