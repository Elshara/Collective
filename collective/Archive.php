<?php
namespace Collective;

/**
 * Several files in one: ZIP, TAR, TAR.GZ. A single file counts as an archive that contains only itself, so that whoever
 * reads something does not have to tell them apart. Nothing is needed for it that a host might not have.
 */
final class Archive extends Folder {

    /** What is in it, once somebody has looked: name => [size, …]. See entries.php */
    public ?array $entries = null;

    /**
     * @param string $path  where the file is
     * @param string $name  how it was called by the person who has sent it
     */
    public function __construct(public readonly string $path, public readonly string $name) { }
}
