<?php
namespace Collective;

/** Something that a person has to know and can put right: a missing title, a wrong password, a file that is too large. */
final class Problem extends \Exception {

    /** @param string $field  the field of the form that has to be changed, if it is one */
    public function __construct(string $message, public readonly string $field = '', int $status = 422) {
        parent::__construct($message, $status);
    }
}
